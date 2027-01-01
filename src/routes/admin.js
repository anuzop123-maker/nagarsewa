import express from 'express';
import bcrypt from 'bcryptjs';
import {
  complaints,
  complaintAssignments,
  complaintUpdates,
  departments,
  feedback,
  users,
  auditLogs,
  wards,
  getActiveWards,
  getActiveDepartments,
  getWardById,
  getDepartmentById,
  getCategoryById,
  getUserById,
  getUserByEmail,
  getLatestAssignmentsMap,
  getNextId,
} from '../data/store.js';
import { requireRole, verifyCsrfToken, logAudit } from '../middleware/auth.js';
import {
  isValidEmail,
  isValidDateYmd,
  parsePositiveInt,
  formatDateYmd,
} from '../utils/helpers.js';

const router = express.Router();

// Admin Dashboard
router.get('/dashboard.php', requireRole('admin'), (req, res) => {
  const stats = {
    total_complaints: complaints.length,
    submitted_complaints: complaints.filter((c) => c.status === 'submitted').length,
    under_review_complaints: complaints.filter((c) => c.status === 'under_review').length,
    assigned_complaints: complaints.filter((c) => c.status === 'assigned').length,
    in_progress_complaints: complaints.filter((c) => c.status === 'in_progress').length,
    resolved_complaints: complaints.filter((c) => c.status === 'resolved').length,
    closed_complaints: complaints.filter((c) => c.status === 'closed').length,
  };

  const userStats = {
    total_users: users.length,
    citizens: users.filter((u) => u.role === 'citizen').length,
    ward_officers: users.filter((u) => u.role === 'ward_officer').length,
    department_staff: users.filter((u) => u.role === 'department_staff').length,
  };

  const now = new Date();
  const monthlyComplaints = complaints.filter((c) => {
    const d = new Date(c.created_at);
    return d.getFullYear() === now.getFullYear() && d.getMonth() === now.getMonth();
  }).length;

  const recentComplaints = complaints
    .slice()
    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
    .slice(0, 8)
    .map((c) => ({
      ...c,
      citizen_name: getUserById(c.citizen_id)?.full_name || 'Unknown',
    }));

  res.render('admin/dashboard', {
    pageTitle: 'Administrator Dashboard',
    activePage: 'dashboard',
    stats,
    userStats,
    monthlyComplaints,
    recentComplaints,
  });
});

// Admin Complaints List
router.get('/complaints.php', requireRole('admin'), (req, res) => {
  const allowedStatuses = [
    'submitted',
    'under_review',
    'assigned',
    'in_progress',
    'resolved',
    'closed',
    'rejected',
  ];
  const search = String(req.query.search || '').trim();
  const rawStatus = String(req.query.status || '').trim();
  const status = allowedStatuses.includes(rawStatus) ? rawStatus : '';
  const rawWardId = parsePositiveInt(req.query.ward_id);
  const wardId = rawWardId && rawWardId >= 1 && rawWardId <= 14 ? rawWardId : null;

  let filtered = complaints.map((c) => ({
    ...c,
    citizen_name: getUserById(c.citizen_id)?.full_name || 'Unknown',
  }));

  if (search) {
    const q = search.toLowerCase();
    filtered = filtered.filter(
      (c) =>
        c.complaint_number.toLowerCase().includes(q) ||
        c.title.toLowerCase().includes(q) ||
        c.citizen_name.toLowerCase().includes(q)
    );
  }
  if (status) {
    filtered = filtered.filter((c) => c.status === status);
  }
  if (wardId) {
    filtered = filtered.filter((c) => c.ward_id === wardId);
  }

  filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));

  const statusCounts = [
    { key: 'submitted', label: 'Submitted', count: complaints.filter((c) => c.status === 'submitted').length },
    { key: 'under_review', label: 'Under Review', count: complaints.filter((c) => c.status === 'under_review').length },
    { key: 'in_progress', label: 'In Progress', count: complaints.filter((c) => c.status === 'in_progress').length },
  ];

  res.render('admin/complaints', {
    pageTitle: 'Complaint Management',
    activePage: 'complaints',
    search,
    status,
    wardId,
    allowedStatuses,
    totalComplaints: complaints.length,
    statusCounts,
    complaints: filtered,
  });
});

// Admin Complaint Details
router.get('/complaint-details.php', requireRole('admin'), (req, res) => {
  const complaintId = parsePositiveInt(req.query.id);
  if (!complaintId) {
    return res.redirect('/admin/complaints.php');
  }

  const c = complaints.find((item) => item.id === complaintId);
  if (!c) {
    return res.redirect('/admin/complaints.php');
  }

  const citizen = getUserById(c.citizen_id);
  const ward = getWardById(c.ward_id);
  const category = getCategoryById(c.category_id);

  const assignments = complaintAssignments
    .filter((ca) => ca.complaint_id === complaintId)
    .sort((a, b) => new Date(b.assigned_at) - new Date(a.assigned_at))
    .map((ca) => ({
      ...ca,
      department_name: getDepartmentById(ca.department_id)?.department_name || 'N/A',
      assigned_staff: ca.assigned_to ? getUserById(ca.assigned_to)?.full_name || null : null,
      assigning_user: ca.assigned_by ? getUserById(ca.assigned_by)?.full_name || null : null,
    }));

  const updates = complaintUpdates
    .filter((u) => u.complaint_id === complaintId)
    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
    .map((u) => ({
      ...u,
      updated_by: getUserById(u.updated_by)?.full_name || 'Unknown',
    }));

  const fb = feedback.find((f) => f.complaint_id === complaintId) || null;

  res.render('admin/complaint-details', {
    pageTitle: 'Complaint Details',
    activePage: 'complaints',
    complaint: {
      ...c,
      citizen_name: citizen?.full_name || 'Unknown',
      citizen_email: citizen?.email || '',
      citizen_phone: citizen?.phone || '',
      ward_number: ward?.ward_number ?? c.ward_id,
      ward_name: ward?.ward_name || '',
      category_name: category?.category_name || 'Uncategorized',
    },
    assignments,
    updates,
    feedback: fb,
  });
});

// Admin Users List
router.get('/users.php', requireRole('admin'), (req, res) => {
  const allowedRoles = ['citizen', 'ward_officer', 'department_staff', 'admin'];
  const search = String(req.query.search || '').trim();
  const rawRole = String(req.query.role || '').trim();
  const role = allowedRoles.includes(rawRole) ? rawRole : '';

  const userStats = {
    total_users: users.length,
    citizens: users.filter((u) => u.role === 'citizen').length,
    ward_officers: users.filter((u) => u.role === 'ward_officer').length,
    department_staff: users.filter((u) => u.role === 'department_staff').length,
    administrators: users.filter((u) => u.role === 'admin').length,
  };

  let filtered = users.slice();
  if (search) {
    const q = search.toLowerCase();
    filtered = filtered.filter(
      (u) =>
        u.full_name.toLowerCase().includes(q) ||
        u.email.toLowerCase().includes(q) ||
        (u.phone && u.phone.toLowerCase().includes(q))
    );
  }
  if (role) {
    filtered = filtered.filter((u) => u.role === role);
  }
  filtered.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));

  res.render('admin/users', {
    pageTitle: 'User Management',
    activePage: 'users',
    search,
    role,
    allowedRoles,
    userStats,
    users: filtered,
  });
});

// Admin Create User GET
router.get('/create-user.php', requireRole('admin'), (req, res) => {
  res.render('admin/create-user', {
    pageTitle: 'Create User',
    activePage: 'users',
    wards: getActiveWards(),
    departments: getActiveDepartments(),
    error: '',
    success: '',
  });
});

// Admin Create User POST
router.post('/create-user.php', requireRole('admin'), async (req, res) => {
  let error = '';
  let success = '';

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    error = 'Invalid request. Please refresh the page.';
  } else {
    const fullName = String(req.body?.full_name || '').trim();
    const email = String(req.body?.email || '').trim().toLowerCase();
    const phone = String(req.body?.phone || '').trim();
    const address = String(req.body?.address || '').trim();
    const role = String(req.body?.role || '').trim();
    const password = String(req.body?.password || '');
    const confirmPassword = String(req.body?.confirm_password || '');
    const wardId = parsePositiveInt(req.body?.ward_id) || 0;
    const departmentId = parsePositiveInt(req.body?.department_id) || 0;

    if (!fullName || !email || !phone || !address || !password || !confirmPassword) {
      error = 'Please complete all required fields.';
    } else if (!isValidEmail(email)) {
      error = 'Please enter a valid email address.';
    } else if (password.length < 8) {
      error = 'Password must contain at least 8 characters.';
    } else if (password !== confirmPassword) {
      error = 'Passwords do not match.';
    } else if (!['ward_officer', 'department_staff'].includes(role)) {
      error = 'Please select a valid user role.';
    } else if (role === 'ward_officer' && wardId <= 0) {
      error = 'Please select a ward for the ward officer.';
    } else if (role === 'department_staff' && departmentId <= 0) {
      error = 'Please select a department for the staff member.';
    } else if (getUserByEmail(email)) {
      error = 'This email address is already registered.';
    } else if (role === 'ward_officer' && (!getWardById(wardId) || getWardById(wardId).is_active !== 1)) {
      error = 'Selected ward is invalid.';
    } else if (
      role === 'department_staff' &&
      (!getDepartmentById(departmentId) || getDepartmentById(departmentId).is_active !== 1)
    ) {
      error = 'Selected department is invalid.';
    } else {
      try {
        const passwordHash = await bcrypt.hash(password, 10);
        const newUserId = getNextId('users');
        users.push({
          id: newUserId,
          full_name: fullName,
          email,
          phone,
          password_hash: passwordHash,
          role,
          ward_id: role === 'ward_officer' ? wardId : null,
          department_id: role === 'department_staff' ? departmentId : null,
          address,
          status: 'active',
          created_at: new Date().toISOString(),
        });
        logAudit(req, 'create_user', 'user', newUserId, `Created account with role: ${role}`);
        success = 'User account created successfully.';
      } catch (err) {
        console.error('NagarSewa create user error:', err);
        error = 'Unable to create user. Please try again.';
      }
    }
  }

  res.render('admin/create-user', {
    pageTitle: 'Create User',
    activePage: 'users',
    wards: getActiveWards(),
    departments: getActiveDepartments(),
    error,
    success,
  });
});

// Create initial Administrator GET
router.get('/create-admin.php', (req, res) => {
  const adminExists = users.some((u) => u.role === 'admin');
  res.render('admin/create-admin', {
    pageTitle: 'Create Administrator',
    activePage: '',
    error: '',
    success: '',
    adminExists,
    form: {},
  });
});

// Create initial Administrator POST
router.post('/create-admin.php', async (req, res) => {
  let adminExists = users.some((u) => u.role === 'admin');
  let error = '';
  let success = '';
  const form = {
    full_name: String(req.body?.full_name || '').trim(),
    email: String(req.body?.email || '').trim().toLowerCase(),
    phone: String(req.body?.phone || '').trim(),
    address: String(req.body?.address || '').trim(),
  };

  if (!adminExists) {
    const password = String(req.body?.password || '');
    const confirmPassword = String(req.body?.confirm_password || '');

    if (!verifyCsrfToken(req, req.body?.csrf_token)) {
      error = 'Invalid request. Please refresh the page.';
    } else if (!form.full_name || !form.email || !form.phone || !form.address || !password || !confirmPassword) {
      error = 'Please complete all fields.';
    } else if (form.full_name.length > 150) {
      error = 'Full name cannot exceed 150 characters.';
    } else if (!isValidEmail(form.email) || form.email.length > 150) {
      error = 'Please enter a valid email address.';
    } else if (form.phone.length > 20) {
      error = 'Phone number cannot exceed 20 characters.';
    } else if (form.address.length > 255) {
      error = 'Address cannot exceed 255 characters.';
    } else if (password.length < 8) {
      error = 'Password must contain at least 8 characters.';
    } else if (password !== confirmPassword) {
      error = 'Passwords do not match.';
    } else if (getUserByEmail(form.email)) {
      error = 'This email address is already registered.';
    } else {
      const passwordHash = await bcrypt.hash(password, 10);
      const adminId = getNextId('users');
      users.push({
        id: adminId,
        full_name: form.full_name,
        email: form.email,
        phone: form.phone,
        password_hash: passwordHash,
        role: 'admin',
        ward_id: null,
        department_id: null,
        address: form.address,
        status: 'active',
        created_at: new Date().toISOString(),
      });
      logAudit(req, 'create_administrator', 'user', adminId, 'Initial administrator account created.');
      adminExists = true;
      success = 'Administrator account created successfully. You can now log in.';
    }
  }

  res.render('admin/create-admin', {
    pageTitle: 'Create Administrator',
    activePage: '',
    error,
    success,
    adminExists,
    form,
  });
});

// Admin Reports & Analytics
router.get('/reports.php', requireRole('admin'), (req, res) => {
  const now = new Date();
  const defaultFromDate = new Date(now.getFullYear(), now.getMonth() - 11, 1);
  const defaultFrom = formatDateYmd(defaultFromDate);
  const defaultTo = formatDateYmd(now);

  let error = '';
  let fromDate = String(req.query.from || defaultFrom).trim();
  let toDate = String(req.query.to || defaultTo).trim();

  if (!isValidDateYmd(fromDate) || !isValidDateYmd(toDate)) {
    error = 'Please select valid report dates.';
    fromDate = defaultFrom;
    toDate = defaultTo;
  } else if (fromDate > toDate) {
    error = 'The start date cannot be later than the end date.';
    fromDate = defaultFrom;
    toDate = defaultTo;
  }

  const startMs = new Date(`${fromDate}T00:00:00`).getTime();
  const endDt = new Date(`${toDate}T00:00:00`);
  endDt.setDate(endDt.getDate() + 1);
  const endExclusiveMs = endDt.getTime();

  const inRange = complaints.filter((c) => {
    const ms = new Date(c.created_at).getTime();
    return ms >= startMs && ms < endExclusiveMs;
  });

  const totalComplaints = inRange.length;
  const pendingComplaints = inRange.filter((c) => ['submitted', 'assigned'].includes(c.status)).length;
  const inProgressComplaints = inRange.filter((c) => c.status === 'in_progress').length;
  const resolvedComplaints = inRange.filter((c) => c.status === 'resolved').length;
  const closedComplaints = inRange.filter((c) => c.status === 'closed').length;
  const completedComplaints = resolvedComplaints + closedComplaints;
  const completionRate =
    totalComplaints > 0 ? Math.round((completedComplaints / totalComplaints) * 1000) / 10 : 0;
  const openComplaints = pendingComplaints + inProgressComplaints;

  // Ward-wise statistics
  const wardList = wards.slice().sort((a, b) => a.ward_number - b.ward_number);
  const wardStatistics = wardList.map((w) => {
    const wc = inRange.filter((c) => c.ward_id === w.id);
    return {
      id: w.id,
      name: w.ward_name,
      total: wc.length,
      pending: wc.filter((c) => ['submitted', 'assigned'].includes(c.status)).length,
      in_progress: wc.filter((c) => c.status === 'in_progress').length,
      resolved: wc.filter((c) => c.status === 'resolved').length,
      closed: wc.filter((c) => c.status === 'closed').length,
    };
  });
  const maximumWardComplaints = wardStatistics.reduce((max, w) => Math.max(max, w.total), 0);

  // Department-wise statistics (latest assignment per complaint)
  const latestMap = getLatestAssignmentsMap();
  const departmentStatistics = departments
    .map((d) => {
      const dc = inRange.filter((c) => latestMap.get(c.id)?.department_id === d.id);
      return {
        department_id: d.id,
        department_name: d.department_name,
        total_complaints: dc.length,
        pending_complaints: dc.filter((c) => ['submitted', 'assigned'].includes(c.status)).length,
        in_progress_complaints: dc.filter((c) => c.status === 'in_progress').length,
        resolved_complaints: dc.filter((c) => c.status === 'resolved').length,
        closed_complaints: dc.filter((c) => c.status === 'closed').length,
      };
    })
    .sort((a, b) => {
      if (b.total_complaints !== a.total_complaints) return b.total_complaints - a.total_complaints;
      return a.department_name.localeCompare(b.department_name);
    });

  // Monthly trend
  const monthMap = new Map();
  for (const c of inRange) {
    const d = new Date(c.created_at);
    const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    const entry = monthMap.get(key) || {
      month_key: key,
      total_complaints: 0,
      resolved_complaints: 0,
      closed_complaints: 0,
    };
    entry.total_complaints += 1;
    if (c.status === 'resolved') entry.resolved_complaints += 1;
    if (c.status === 'closed') entry.closed_complaints += 1;
    monthMap.set(key, entry);
  }
  const monthlyStatistics = Array.from(monthMap.values()).sort((a, b) =>
    a.month_key.localeCompare(b.month_key)
  );
  const maximumMonthlyComplaints = monthlyStatistics.reduce(
    (max, m) => Math.max(max, m.total_complaints),
    0
  );

  res.render('admin/reports', {
    pageTitle: 'Reports & Analytics',
    activePage: 'reports',
    error,
    fromDate,
    toDate,
    totalComplaints,
    pendingComplaints,
    inProgressComplaints,
    resolvedComplaints,
    closedComplaints,
    completedComplaints,
    completionRate,
    openComplaints,
    wardStatistics,
    maximumWardComplaints,
    departmentStatistics,
    monthlyStatistics,
    maximumMonthlyComplaints,
  });
});

// Admin Audit Logs
router.get('/audit-logs.php', requireRole('admin'), (req, res) => {
  const allowedActions = [
    'login',
    'logout',
    'create_user',
    'submit_complaint',
    'assign_complaint',
    'update_complaint',
    'verify_resolution',
    'submit_feedback',
  ];

  const search = String(req.query.search || '').trim();
  const rawAction = String(req.query.action || '').trim();
  const actionFilter = allowedActions.includes(rawAction) ? rawAction : '';

  const stats = {
    total_logs: auditLogs.length,
    active_users: new Set(auditLogs.map((l) => l.actor_user_id).filter((id) => id !== null)).size,
    action_types: new Set(auditLogs.map((l) => l.action)).size,
  };

  let filtered = auditLogs.map((a) => {
    const actor = a.actor_user_id ? getUserById(a.actor_user_id) : null;
    return {
      ...a,
      full_name: actor?.full_name || null,
      email: actor?.email || null,
    };
  });

  if (search) {
    const q = search.toLowerCase();
    filtered = filtered.filter(
      (a) =>
        (a.action || '').toLowerCase().includes(q) ||
        (a.entity_type || '').toLowerCase().includes(q) ||
        (a.details || '').toLowerCase().includes(q) ||
        (a.full_name || '').toLowerCase().includes(q) ||
        (a.email || '').toLowerCase().includes(q)
    );
  }
  if (actionFilter) {
    filtered = filtered.filter((a) => a.action === actionFilter);
  }

  filtered.sort((a, b) => {
    const t = new Date(b.created_at) - new Date(a.created_at);
    return t !== 0 ? t : b.id - a.id;
  });

  const perPage = 20;
  const totalRecords = filtered.length;
  const totalPages = Math.max(1, Math.ceil(totalRecords / perPage));
  let page = parsePositiveInt(req.query.page) || 1;
  page = Math.min(page, totalPages);
  const offset = (page - 1) * perPage;

  res.render('admin/audit-logs', {
    pageTitle: 'Audit Logs',
    activePage: 'audit-logs',
    search,
    actionFilter,
    allowedActions,
    stats,
    logs: filtered.slice(offset, offset + perPage),
    page,
    totalPages,
    totalRecords,
  });
});

export default router;
