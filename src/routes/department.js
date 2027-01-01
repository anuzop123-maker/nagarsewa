import express from 'express';
import {
  complaints,
  complaintImages,
  complaintAssignments,
  complaintUpdates,
  notifications,
  getDepartmentById,
  getCategoryById,
  getWardById,
  getUserById,
  getLatestAssignment,
  getLatestAssignmentsMap,
  getNextId,
  addNotification,
} from '../data/store.js';
import { requireRole, verifyCsrfToken, logAudit } from '../middleware/auth.js';
import {
  isSafeComplaintImage,
  buildGoogleMapsUrl,
  parsePositiveInt,
  PRIORITY_ORDER,
  statusLabel,
} from '../utils/helpers.js';

const router = express.Router();

function getVisibleDepartmentRecords(departmentId, userId) {
  const latestMap = getLatestAssignmentsMap();
  const records = [];
  for (const c of complaints) {
    const ca = latestMap.get(c.id);
    if (!ca || ca.department_id !== departmentId) continue;
    if (ca.assigned_to !== null && ca.assigned_to !== userId) continue;
    records.push({ complaint: c, assignment: ca });
  }
  return records;
}

function sortDepartmentRecords(records) {
  return records.sort((a, b) => {
    const availA = a.assignment.assigned_to === null ? 0 : 1;
    const availB = b.assignment.assigned_to === null ? 0 : 1;
    if (availA !== availB) return availA - availB;

    const pA = PRIORITY_ORDER[a.complaint.priority] ?? 99;
    const pB = PRIORITY_ORDER[b.complaint.priority] ?? 99;
    if (pA !== pB) return pA - pB;

    return new Date(b.complaint.created_at) - new Date(a.complaint.created_at);
  });
}

// Department Dashboard
router.get('/dashboard.php', requireRole('department_staff'), (req, res) => {
  const userId = Number(req.session.user_id || 0);
  const departmentId = Number(req.session.department_id || 0);

  if (userId <= 0 || departmentId <= 0) {
    return res
      .status(403)
      .send('Your account is not assigned to a department. Please contact the administrator.');
  }

  const department = getDepartmentById(departmentId);
  if (!department || department.is_active !== 1) {
    return res
      .status(403)
      .send('Your department is unavailable. Please contact the administrator.');
  }

  const records = getVisibleDepartmentRecords(departmentId, userId);
  const stats = {
    total_complaints: records.length,
    pending: records.filter((r) => r.complaint.status === 'assigned').length,
    in_progress: records.filter((r) => r.complaint.status === 'in_progress').length,
    resolved: records.filter((r) => r.complaint.status === 'resolved').length,
    closed: records.filter((r) => r.complaint.status === 'closed').length,
    available: records.filter((r) => r.assignment.assigned_to === null).length,
  };

  const recentComplaints = sortDepartmentRecords(records.slice())
    .slice(0, 8)
    .map(({ complaint: c, assignment: ca }) => {
      const ward = getWardById(c.ward_id);
      return {
        ...c,
        category_name: getCategoryById(c.category_id)?.category_name || 'Uncategorized',
        ward_number: ward?.ward_number ?? null,
        ward_name: ward?.ward_name || '',
        assigned_to: ca.assigned_to,
        assigned_staff: ca.assigned_to ? getUserById(ca.assigned_to)?.full_name || null : null,
      };
    });

  res.render('department/dashboard', {
    pageTitle: 'Department Dashboard',
    activePage: 'dashboard',
    department,
    stats,
    recentComplaints,
  });
});

// Department Complaints List
router.get('/complaints.php', requireRole('department_staff'), (req, res) => {
  const userId = Number(req.session.user_id || 0);
  const departmentId = Number(req.session.department_id || 0);
  if (departmentId <= 0 || userId <= 0) {
    return res
      .status(403)
      .send('Your account is not assigned to a department. Please contact the administrator.');
  }

  const department = getDepartmentById(departmentId);
  if (!department || department.is_active !== 1) {
    return res
      .status(403)
      .send('Your assigned department is unavailable. Please contact the administrator.');
  }

  const allowedStatuses = ['assigned', 'in_progress', 'resolved', 'closed'];
  const search = String(req.query.search || '').trim().slice(0, 100);
  const rawStatus = String(req.query.status || '').trim();
  const status = allowedStatuses.includes(rawStatus) ? rawStatus : '';
  const rawAssign = String(req.query.assignment || '').trim();
  const assignmentFilter = ['available', 'mine'].includes(rawAssign) ? rawAssign : '';

  const allRecords = getVisibleDepartmentRecords(departmentId, userId);
  const stats = {
    total_complaints: allRecords.length,
    assigned_count: allRecords.filter((r) => r.complaint.status === 'assigned').length,
    progress_count: allRecords.filter((r) => r.complaint.status === 'in_progress').length,
    resolved_count: allRecords.filter((r) => r.complaint.status === 'resolved').length,
    closed_count: allRecords.filter((r) => r.complaint.status === 'closed').length,
    available_count: allRecords.filter((r) => r.assignment.assigned_to === null).length,
  };

  let filtered = allRecords.map(({ complaint: c, assignment: ca }) => ({
    ...c,
    citizen_name: getUserById(c.citizen_id)?.full_name || 'Unknown',
    category_name: getCategoryById(c.category_id)?.category_name || 'Uncategorized',
    assigned_to: ca.assigned_to,
    assigned_at: ca.assigned_at,
    assigned_staff: ca.assigned_to ? getUserById(ca.assigned_to)?.full_name || null : null,
  }));

  if (status) filtered = filtered.filter((c) => c.status === status);
  if (assignmentFilter === 'available') filtered = filtered.filter((c) => c.assigned_to === null);
  if (assignmentFilter === 'mine') filtered = filtered.filter((c) => c.assigned_to === userId);
  if (search) {
    const q = search.toLowerCase();
    filtered = filtered.filter(
      (c) =>
        c.complaint_number.toLowerCase().includes(q) ||
        c.title.toLowerCase().includes(q) ||
        c.location.toLowerCase().includes(q) ||
        c.citizen_name.toLowerCase().includes(q)
    );
  }

  filtered.sort((a, b) => {
    const availA = a.assigned_to === null ? 0 : 1;
    const availB = b.assigned_to === null ? 0 : 1;
    if (availA !== availB) return availA - availB;
    const pA = PRIORITY_ORDER[a.priority] ?? 99;
    const pB = PRIORITY_ORDER[b.priority] ?? 99;
    if (pA !== pB) return pA - pB;
    return new Date(b.created_at) - new Date(a.created_at);
  });

  res.render('department/complaints', {
    pageTitle: 'Department Complaints',
    activePage: 'complaints',
    department,
    stats,
    complaints: filtered,
    search,
    status,
    assignmentFilter,
    allowedStatuses,
  });
});

function buildDepartmentComplaintDetail(complaintId, departmentId) {
  const c = complaints.find((item) => item.id === complaintId);
  if (!c) return null;
  const latestCa = getLatestAssignment(complaintId);
  if (!latestCa || latestCa.department_id !== departmentId) return null;

  const citizen = getUserById(c.citizen_id);
  const ward = getWardById(c.ward_id);
  const category = getCategoryById(c.category_id);
  const department = getDepartmentById(latestCa.department_id);

  const imgs = complaintImages
    .filter((img) => img.complaint_id === complaintId && isSafeComplaintImage(img.image_path))
    .sort((a, b) => a.id - b.id);
  if (isSafeComplaintImage(c.image_path) && !imgs.some((img) => img.image_path === c.image_path)) {
    imgs.unshift({ id: 0, image_path: c.image_path, created_at: c.created_at });
  }

  const mapInfo = buildGoogleMapsUrl(c.latitude, c.longitude, c.location);

  const updates = complaintUpdates
    .filter((u) => u.complaint_id === complaintId)
    .sort((a, b) => {
      const t = new Date(b.created_at) - new Date(a.created_at);
      return t !== 0 ? t : b.id - a.id;
    })
    .map((u) => ({
      ...u,
      updater_name: getUserById(u.updated_by)?.full_name || 'Unknown',
    }));

  const assignments = complaintAssignments
    .filter((ca) => ca.complaint_id === complaintId)
    .sort((a, b) => {
      const t = new Date(b.assigned_at) - new Date(a.assigned_at);
      return t !== 0 ? t : b.id - a.id;
    })
    .map((ca) => ({
      ...ca,
      department_name: getDepartmentById(ca.department_id)?.department_name || 'N/A',
      assigned_staff: ca.assigned_to ? getUserById(ca.assigned_to)?.full_name || null : null,
      assigning_user: ca.assigned_by ? getUserById(ca.assigned_by)?.full_name || null : null,
    }));

  return {
    rawComplaint: c,
    rawAssignment: latestCa,
    complaint: {
      ...c,
      citizen_name: citizen?.full_name || 'Unknown',
      citizen_email: citizen?.email || '',
      citizen_phone: citizen?.phone || 'Not provided',
      ward_number: ward?.ward_number ?? null,
      ward_name: ward?.ward_name || '',
      category_name: category?.category_name || 'Uncategorized',
      assignment_id: latestCa.id,
      assigned_to: latestCa.assigned_to,
      assigned_at: latestCa.assigned_at,
      assignment_note: latestCa.assignment_note,
      department_name: department?.department_name || '',
    },
    images: imgs,
    hasCoordinates: mapInfo.hasCoordinates,
    googleMapsUrl: mapInfo.url,
    updates,
    assignments,
  };
}

// Department Complaint Details GET
router.get('/complaint-details.php', requireRole('department_staff'), (req, res) => {
  const userId = Number(req.session.user_id || 0);
  const departmentId = Number(req.session.department_id || 0);
  const complaintId = parsePositiveInt(req.query.id);

  if (userId <= 0 || departmentId <= 0 || !complaintId) {
    return res.status(400).send('Invalid complaint request.');
  }

  const data = buildDepartmentComplaintDetail(complaintId, departmentId);
  if (!data) {
    return res.status(404).send('Complaint not found in your department.');
  }

  if (data.rawAssignment.assigned_to !== null && data.rawAssignment.assigned_to !== userId) {
    return res.status(403).send('This complaint is assigned to another staff member.');
  }

  res.render('department/complaint-details', {
    pageTitle: 'Complaint Details',
    activePage: 'complaints',
    ...data,
    error: '',
    claimed: req.query.claimed !== undefined,
    updated: req.query.updated !== undefined,
    canUpdate: Number(data.rawAssignment.assigned_to || 0) === userId,
    canClaim: data.rawAssignment.assigned_to === null && data.rawComplaint.status === 'assigned',
    isSafeComplaintImage,
  });
});

// Department Complaint Details POST (claim / update status)
router.post('/complaint-details.php', requireRole('department_staff'), (req, res) => {
  const userId = Number(req.session.user_id || 0);
  const departmentId = Number(req.session.department_id || 0);
  const complaintId = parsePositiveInt(req.query.id);

  if (userId <= 0 || departmentId <= 0 || !complaintId) {
    return res.status(400).send('Invalid complaint request.');
  }

  const data = buildDepartmentComplaintDetail(complaintId, departmentId);
  if (!data) {
    return res.status(404).send('Complaint not found in your department.');
  }
  if (data.rawAssignment.assigned_to !== null && data.rawAssignment.assigned_to !== userId) {
    return res.status(403).send('This complaint is assigned to another staff member.');
  }

  let error = '';
  const c = data.rawComplaint;
  const ca = data.rawAssignment;

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    error = 'Invalid security token. Please refresh the page and try again.';
  } else if (req.body?.claim_complaint) {
    if (ca.assigned_to !== null) {
      error = 'This complaint has already been assigned.';
    } else if (c.status !== 'assigned') {
      error = 'This complaint cannot be claimed in its current status.';
    } else {
      ca.assigned_to = userId;
      logAudit(
        req,
        'complaint_claimed',
        'complaint',
        complaintId,
        `Department staff claimed complaint ${c.complaint_number}`
      );
      return res.redirect(`/department/complaint-details.php?id=${complaintId}&claimed=1`);
    }
  } else if (req.body?.update_status) {
    const newStatus = String(req.body?.new_status || '').trim();
    const message = String(req.body?.update_message || '').trim();
    const allowedTransitions = {
      assigned: ['in_progress'],
      in_progress: ['resolved'],
    };

    const currentStatus = c.status;
    if (
      !allowedTransitions[currentStatus] ||
      !allowedTransitions[currentStatus].includes(newStatus)
    ) {
      error = 'Invalid status transition.';
    } else if (message.length < 5) {
      error = 'Please provide a progress message of at least 5 characters.';
    } else if (message.length > 2000) {
      error = 'The progress message cannot exceed 2,000 characters.';
    } else if (Number(ca.assigned_to || 0) !== userId) {
      error = 'You must claim this complaint before updating it.';
    } else {
      const now = new Date().toISOString();
      c.status = newStatus;
      c.updated_at = now;

      complaintUpdates.push({
        id: getNextId('complaintUpdates'),
        complaint_id: complaintId,
        updated_by: userId,
        old_status: currentStatus,
        new_status: newStatus,
        update_message: message,
        image_path: null,
        created_at: now,
      });

      addNotification(
        c.citizen_id,
        'Complaint Progress Updated',
        `Your complaint ${c.complaint_number} has been updated to ${statusLabel(newStatus)}.`
      );

      logAudit(
        req,
        'complaint_status_updated',
        'complaint',
        complaintId,
        `Status changed from ${currentStatus} to ${newStatus}`
      );

      return res.redirect(`/department/complaint-details.php?id=${complaintId}&updated=1`);
    }
  } else {
    error = 'Invalid form submission.';
  }

  return res.render('department/complaint-details', {
    pageTitle: 'Complaint Details',
    activePage: 'complaints',
    ...data,
    error,
    claimed: false,
    updated: false,
    canUpdate: Number(ca.assigned_to || 0) === userId,
    canClaim: ca.assigned_to === null && c.status === 'assigned',
    isSafeComplaintImage,
  });
});

// Department Notifications GET
router.get('/notifications.php', requireRole('department_staff'), (req, res) => {
  const userId = Number(req.session.user_id || 0);
  if (userId <= 0) return res.status(403).send('Invalid user session.');

  const all = notifications
    .filter((n) => n.user_id === userId)
    .sort((a, b) => {
      const t = new Date(b.created_at) - new Date(a.created_at);
      return t !== 0 ? t : b.id - a.id;
    });

  const perPage = 15;
  const totalNotifications = all.length;
  const unreadCount = all.filter((n) => n.is_read === 0).length;
  const totalPages = Math.max(1, Math.ceil(totalNotifications / perPage));
  let page = parsePositiveInt(req.query.page) || 1;
  page = Math.min(page, totalPages);
  const offset = (page - 1) * perPage;

  const success =
    req.query.updated === 'all'
      ? 'All notifications marked as read.'
      : req.query.updated === 'one'
      ? 'Notification marked as read.'
      : '';

  res.render('department/notifications', {
    pageTitle: 'Notifications',
    activePage: 'notifications',
    error: '',
    success,
    totalNotifications,
    unreadCount,
    totalPages,
    page,
    notifications: all.slice(offset, offset + perPage),
  });
});

// Department Notifications POST
router.post('/notifications.php', requireRole('department_staff'), (req, res) => {
  const userId = Number(req.session.user_id || 0);
  if (userId <= 0) return res.status(403).send('Invalid user session.');

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    const all = notifications.filter((n) => n.user_id === userId);
    return res.render('department/notifications', {
      pageTitle: 'Notifications',
      activePage: 'notifications',
      error: 'Invalid request. Please refresh the page and try again.',
      success: '',
      totalNotifications: all.length,
      unreadCount: all.filter((n) => n.is_read === 0).length,
      totalPages: Math.max(1, Math.ceil(all.length / 15)),
      page: 1,
      notifications: all.slice(0, 15),
    });
  }

  const action = String(req.body?.action || '').trim();
  if (action === 'mark_all_read') {
    for (const n of notifications) {
      if (n.user_id === userId && n.is_read === 0) n.is_read = 1;
    }
    return res.redirect('/department/notifications.php?updated=all');
  }

  if (action === 'mark_read') {
    const notificationId = parsePositiveInt(req.body?.notification_id);
    if (notificationId) {
      const target = notifications.find((n) => n.id === notificationId && n.user_id === userId);
      if (target) target.is_read = 1;
    }
    return res.redirect('/department/notifications.php?updated=one');
  }

  return res.redirect('/department/notifications.php');
});

export default router;
