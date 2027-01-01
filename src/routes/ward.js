import express from 'express';
import {
  complaints,
  complaintImages,
  complaintAssignments,
  complaintUpdates,
  departments,
  notifications,
  users,
  getUserById,
  getCategoryById,
  getDepartmentById,
  getLatestAssignment,
  getNextId,
  addNotification,
} from '../data/store.js';
import { requireRole, verifyCsrfToken, logAudit } from '../middleware/auth.js';
import { isSafeComplaintImage, buildGoogleMapsUrl, parsePositiveInt } from '../utils/helpers.js';

const router = express.Router();

// Ward Dashboard
router.get('/dashboard.php', requireRole('ward_officer'), (req, res) => {
  const wardId = Number(req.session.ward_id || 0);
  if (wardId <= 0) {
    return res
      .status(403)
      .send('Your account is not assigned to a valid ward. Please contact the administrator.');
  }

  const wardComplaints = complaints.filter((c) => c.ward_id === wardId);
  const stats = {
    total: wardComplaints.length,
    submitted: wardComplaints.filter((c) => c.status === 'submitted').length,
    under_review: wardComplaints.filter((c) => c.status === 'under_review').length,
    assigned: wardComplaints.filter((c) => c.status === 'assigned').length,
    in_progress: wardComplaints.filter((c) => c.status === 'in_progress').length,
    resolved: wardComplaints.filter((c) => c.status === 'resolved').length,
    closed: wardComplaints.filter((c) => c.status === 'closed').length,
  };

  const recentComplaints = wardComplaints
    .slice()
    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
    .slice(0, 8)
    .map((c) => ({
      ...c,
      citizen_name: getUserById(c.citizen_id)?.full_name || 'Unknown',
    }));

  res.render('ward/dashboard', {
    pageTitle: 'Ward Dashboard',
    activePage: 'dashboard',
    wardId,
    stats,
    verificationCount: stats.resolved,
    recentComplaints,
  });
});

// Ward Complaints List
router.get('/complaints.php', requireRole('ward_officer'), (req, res) => {
  const wardId = Number(req.session.ward_id || 0);
  if (wardId <= 0) {
    return res.status(403).send('Your account is not assigned to a valid ward.');
  }

  const allowedStatuses = ['submitted', 'under_review', 'assigned', 'in_progress', 'resolved', 'closed'];
  const search = String(req.query.search || '').trim();
  const rawStatus = String(req.query.status || '').trim();
  const status = allowedStatuses.includes(rawStatus) ? rawStatus : '';

  const wardComplaints = complaints.filter((c) => c.ward_id === wardId);
  const stats = {
    total: wardComplaints.length,
    submitted: wardComplaints.filter((c) => c.status === 'submitted').length,
    active: wardComplaints.filter((c) => ['under_review', 'assigned', 'in_progress'].includes(c.status))
      .length,
    resolved: wardComplaints.filter((c) => c.status === 'resolved').length,
    closed: wardComplaints.filter((c) => c.status === 'closed').length,
  };

  let filtered = wardComplaints.map((c) => ({
    ...c,
    citizen_name: getUserById(c.citizen_id)?.full_name || 'Unknown',
  }));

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
  if (status) {
    filtered = filtered.filter((c) => c.status === status);
  }

  filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));

  res.render('ward/complaints', {
    pageTitle: 'Ward Complaints',
    activePage: 'complaints',
    wardId,
    search,
    status,
    allowedStatuses,
    stats,
    complaints: filtered,
  });
});

// Ward Complaint Details
router.get('/complaint-details.php', requireRole('ward_officer'), (req, res) => {
  const wardId = Number(req.session.ward_id || 0);
  const complaintId = parsePositiveInt(req.query.id);

  if (wardId <= 0) {
    return res.status(403).send('Your account is not assigned to a valid ward.');
  }
  if (!complaintId) {
    return res.status(400).send('Invalid complaint ID.');
  }

  const c = complaints.find((item) => item.id === complaintId && item.ward_id === wardId);
  if (!c) {
    return res.status(404).send('Complaint not found or you do not have permission to view it.');
  }

  const citizen = getUserById(c.citizen_id);
  const category = getCategoryById(c.category_id);

  const latestCa = getLatestAssignment(complaintId);
  const assignment = latestCa
    ? {
        ...latestCa,
        department_name:
          getDepartmentById(latestCa.department_id)?.department_name ||
          `Department #${latestCa.department_id}`,
        staff_name: latestCa.assigned_to
          ? getUserById(latestCa.assigned_to)?.full_name || 'Not yet assigned to staff'
          : 'Not yet assigned to staff',
      }
    : null;

  const imgs = complaintImages
    .filter((img) => img.complaint_id === complaintId && isSafeComplaintImage(img.image_path))
    .sort((a, b) => a.id - b.id);

  if (isSafeComplaintImage(c.image_path) && !imgs.some((img) => img.image_path === c.image_path)) {
    imgs.unshift({ id: 0, image_path: c.image_path, created_at: c.created_at });
  }

  const mapInfo = buildGoogleMapsUrl(c.latitude, c.longitude, c.location);

  const history = complaintUpdates
    .filter((u) => u.complaint_id === complaintId)
    .sort((a, b) => {
      const t = new Date(b.created_at) - new Date(a.created_at);
      return t !== 0 ? t : b.id - a.id;
    })
    .map((u) => {
      const updater = getUserById(u.updated_by);
      return {
        ...u,
        updated_by_name: updater?.full_name || 'System',
        updated_by_role: updater?.role || '',
      };
    });

  res.render('ward/complaint-details', {
    pageTitle: 'Complaint Details',
    activePage: 'complaints',
    wardId,
    complaint: {
      ...c,
      citizen_name: citizen?.full_name || 'Unknown',
      citizen_email: citizen?.email || '',
      citizen_phone: citizen?.phone || 'Not provided',
      category_name: category?.category_name || 'Not specified',
    },
    assignment,
    images: imgs,
    hasCoordinates: mapInfo.hasCoordinates,
    googleMapsUrl: mapInfo.url,
    history,
    isSafeComplaintImage,
  });
});

// Assign Complaint helpers
function getDepartmentStaffList(deptId) {
  if (!deptId || deptId <= 0) return [];
  return users
    .filter((u) => u.role === 'department_staff' && u.department_id === deptId && u.status === 'active')
    .sort((a, b) => a.full_name.localeCompare(b.full_name));
}

// Assign Complaint GET
router.get('/assign-complaint.php', requireRole('ward_officer'), (req, res) => {
  const wardId = Number(req.session.ward_id || 0);
  const complaintId = parsePositiveInt(req.query.id);

  if (wardId <= 0 || !complaintId) {
    return res.status(400).send('Invalid complaint or user information.');
  }

  const c = complaints.find((item) => item.id === complaintId && item.ward_id === wardId);
  if (!c) {
    return res.status(404).send('Complaint not found in your ward.');
  }
  if (!['submitted', 'under_review', 'assigned'].includes(c.status)) {
    return res.send('This complaint cannot be assigned in its current status.');
  }

  const activeDepts = departments
    .filter((d) => d.is_active === 1)
    .sort((a, b) => a.department_name.localeCompare(b.department_name));

  res.render('ward/assign-complaint', {
    pageTitle: 'Assign Complaint',
    activePage: 'complaints',
    complaint: {
      ...c,
      category_name: getCategoryById(c.category_id)?.category_name || 'Not specified',
    },
    departments: activeDepts,
    staffMembers: [],
    selectedDepartment: 0,
    selectedStaff: 0,
    assignmentNote: '',
    errors: [],
  });
});

// Assign Complaint POST
router.post('/assign-complaint.php', requireRole('ward_officer'), (req, res) => {
  const wardId = Number(req.session.ward_id || 0);
  const assignedBy = Number(req.session.user_id || 0);
  const complaintId = parsePositiveInt(req.query.id);

  if (wardId <= 0 || assignedBy <= 0 || !complaintId) {
    return res.status(400).send('Invalid complaint or user information.');
  }

  const c = complaints.find((item) => item.id === complaintId && item.ward_id === wardId);
  if (!c) {
    return res.status(404).send('Complaint not found in your ward.');
  }
  const allowedStatuses = ['submitted', 'under_review', 'assigned'];
  if (!allowedStatuses.includes(c.status)) {
    return res.send('This complaint cannot be assigned in its current status.');
  }

  const errors = [];
  const selectedDepartment = parsePositiveInt(req.body?.department_id) || 0;
  const staffInput = String(req.body?.assigned_to || '').trim();
  const assignmentNote = String(req.body?.assignment_note || '').trim();
  let selectedStaff = 0;

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    errors.push('Session validation failed. Please refresh and try again.');
  }

  if (selectedDepartment <= 0) {
    errors.push('Please select a valid department.');
  } else if (!getDepartmentById(selectedDepartment)) {
    errors.push('The selected department does not exist.');
  }

  if (staffInput !== '') {
    const parsedStaff = parsePositiveInt(staffInput);
    if (!parsedStaff) {
      errors.push('Please select a valid staff member.');
    } else {
      selectedStaff = parsedStaff;
      const staffUser = users.find(
        (u) =>
          u.id === selectedStaff &&
          u.role === 'department_staff' &&
          u.department_id === selectedDepartment &&
          u.status === 'active'
      );
      if (!staffUser) {
        errors.push('The selected staff member is not active in this department.');
      }
    }
  }

  if (assignmentNote.length > 1000) {
    errors.push('Assignment note cannot exceed 1000 characters.');
  }

  if (errors.length === 0) {
    const oldStatus = c.status;
    const newStatus = 'assigned';
    const now = new Date().toISOString();

    complaintAssignments.push({
      id: getNextId('complaintAssignments'),
      complaint_id: complaintId,
      department_id: selectedDepartment,
      assigned_to: selectedStaff > 0 ? selectedStaff : null,
      assigned_by: assignedBy,
      assignment_note: assignmentNote,
      assigned_at: now,
    });

    c.status = newStatus;
    c.updated_at = now;

    let historyMessage = 'Complaint forwarded to the selected department.';
    if (assignmentNote) {
      historyMessage += ` Note: ${assignmentNote}`;
    }

    complaintUpdates.push({
      id: getNextId('complaintUpdates'),
      complaint_id: complaintId,
      updated_by: assignedBy,
      old_status: oldStatus,
      new_status: newStatus,
      update_message: historyMessage,
      image_path: null,
      created_at: now,
    });

    if (selectedStaff > 0) {
      addNotification(
        selectedStaff,
        'New Complaint Assigned',
        `Complaint ${c.complaint_number} has been assigned to you.`
      );
    } else {
      for (const s of getDepartmentStaffList(selectedDepartment)) {
        addNotification(
          s.id,
          'New Department Complaint',
          `Complaint ${c.complaint_number} has been forwarded to your department.`
        );
      }
    }

    addNotification(
      c.citizen_id,
      'Complaint Forwarded',
      `Your complaint ${c.complaint_number} has been forwarded to the concerned department.`
    );

    logAudit(
      req,
      'assign_complaint',
      'complaint',
      complaintId,
      `Complaint forwarded to department ID: ${selectedDepartment}`
    );

    return res.redirect(`/ward/complaint-details.php?id=${complaintId}&assigned=1`);
  }

  const activeDepts = departments
    .filter((d) => d.is_active === 1)
    .sort((a, b) => a.department_name.localeCompare(b.department_name));

  return res.render('ward/assign-complaint', {
    pageTitle: 'Assign Complaint',
    activePage: 'complaints',
    complaint: {
      ...c,
      category_name: getCategoryById(c.category_id)?.category_name || 'Not specified',
    },
    departments: activeDepts,
    staffMembers: getDepartmentStaffList(selectedDepartment),
    selectedDepartment,
    selectedStaff,
    assignmentNote,
    errors,
  });
});

// Verify Resolution GET
router.get('/verify-resolution.php', requireRole('ward_officer'), (req, res) => {
  const wardId = Number(req.session.ward_id || 0);
  const complaintId = parsePositiveInt(req.query.id);
  if (wardId <= 0 || !complaintId) {
    return res.status(400).send('Invalid complaint or user information.');
  }

  const c = complaints.find((item) => item.id === complaintId && item.ward_id === wardId);
  if (!c) return res.status(404).send('Complaint not found in your ward.');
  if (c.status !== 'resolved') return res.send('Only resolved complaints can be verified.');

  const latestCa = getLatestAssignment(complaintId);
  res.render('ward/verify-resolution', {
    pageTitle: 'Verify Resolution',
    activePage: 'complaints',
    complaint: {
      ...c,
      category_name: getCategoryById(c.category_id)?.category_name || 'Not specified',
      department_name: latestCa
        ? getDepartmentById(latestCa.department_id)?.department_name || 'Not specified'
        : 'Not specified',
      staff_name: latestCa?.assigned_to
        ? getUserById(latestCa.assigned_to)?.full_name || 'Not individually assigned'
        : 'Not individually assigned',
    },
    errors: [],
    action: '',
    verificationNote: '',
  });
});

// Verify Resolution POST
router.post('/verify-resolution.php', requireRole('ward_officer'), (req, res) => {
  const wardId = Number(req.session.ward_id || 0);
  const userId = Number(req.session.user_id || 0);
  const complaintId = parsePositiveInt(req.query.id);
  if (wardId <= 0 || userId <= 0 || !complaintId) {
    return res.status(400).send('Invalid complaint or user information.');
  }

  const c = complaints.find((item) => item.id === complaintId && item.ward_id === wardId);
  if (!c) return res.status(404).send('Complaint not found in your ward.');
  if (c.status !== 'resolved') return res.send('Only resolved complaints can be verified.');

  const errors = [];
  const action = String(req.body?.action || '').trim();
  const verificationNote = String(req.body?.verification_note || '').trim();

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    errors.push('Session validation failed. Please refresh the page.');
  }
  if (!['close', 'return'].includes(action)) {
    errors.push('Please select a valid verification action.');
  }
  if (!verificationNote) {
    errors.push('Please provide a verification note.');
  }
  if (verificationNote.length > 1000) {
    errors.push('Verification note cannot exceed 1000 characters.');
  }

  if (errors.length === 0) {
    const oldStatus = 'resolved';
    const isClose = action === 'close';
    const newStatus = isClose ? 'closed' : 'in_progress';
    const notificationTitle = isClose ? 'Complaint Closed' : 'Complaint Returned for Further Work';
    const notificationMessage = isClose
      ? `Your complaint ${c.complaint_number} has been verified and closed by the ward office.`
      : `Your complaint ${c.complaint_number} has been returned to the department for further work.`;
    const historyMessage =
      (isClose
        ? 'Resolution verified and complaint closed. '
        : 'Resolution was not accepted. Complaint returned for further work. ') + verificationNote;

    const now = new Date().toISOString();
    c.status = newStatus;
    c.updated_at = now;

    complaintUpdates.push({
      id: getNextId('complaintUpdates'),
      complaint_id: complaintId,
      updated_by: userId,
      old_status: oldStatus,
      new_status: newStatus,
      update_message: historyMessage,
      image_path: null,
      created_at: now,
    });

    addNotification(c.citizen_id, notificationTitle, notificationMessage);
    logAudit(
      req,
      'verify_resolution',
      'complaint',
      complaintId,
      `Verification action: ${action}. ${verificationNote}`
    );

    return res.redirect(`/ward/complaint-details.php?id=${complaintId}&verified=1`);
  }

  const latestCa = getLatestAssignment(complaintId);
  return res.render('ward/verify-resolution', {
    pageTitle: 'Verify Resolution',
    activePage: 'complaints',
    complaint: {
      ...c,
      category_name: getCategoryById(c.category_id)?.category_name || 'Not specified',
      department_name: latestCa
        ? getDepartmentById(latestCa.department_id)?.department_name || 'Not specified'
        : 'Not specified',
      staff_name: latestCa?.assigned_to
        ? getUserById(latestCa.assigned_to)?.full_name || 'Not individually assigned'
        : 'Not individually assigned',
    },
    errors,
    action,
    verificationNote,
  });
});

// Ward Notifications GET
router.get('/notifications.php', requireRole('ward_officer'), (req, res) => {
  renderWardNotifications(req, res, '', '');
});

function renderWardNotifications(req, res, error, success) {
  const userId = Number(req.session.user_id || 0);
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

  res.render('ward/notifications', {
    pageTitle: 'Notifications',
    activePage: 'notifications',
    error,
    success,
    totalNotifications,
    unreadCount,
    totalPages,
    page,
    notifications: all.slice(offset, offset + perPage),
  });
}

// Ward Notifications POST
router.post('/notifications.php', requireRole('ward_officer'), (req, res) => {
  const userId = Number(req.session.user_id || 0);
  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    return renderWardNotifications(
      req,
      res,
      'Invalid request. Please refresh the page and try again.',
      ''
    );
  }

  const action = String(req.body?.action || '').trim();
  if (action === 'mark_all_read') {
    for (const n of notifications) {
      if (n.user_id === userId && n.is_read === 0) n.is_read = 1;
    }
    return renderWardNotifications(req, res, '', 'All notifications marked as read.');
  }

  if (action === 'mark_read') {
    const notificationId = parsePositiveInt(req.body?.notification_id);
    if (!notificationId) {
      return renderWardNotifications(req, res, 'Invalid notification.', '');
    }
    const target = notifications.find((n) => n.id === notificationId && n.user_id === userId);
    if (target && target.is_read === 0) {
      target.is_read = 1;
      return renderWardNotifications(req, res, '', 'Notification marked as read.');
    }
    return renderWardNotifications(
      req,
      res,
      '',
      'The notification is already marked as read or is unavailable.'
    );
  }

  return renderWardNotifications(req, res, 'Invalid notification action.', '');
});

export default router;
