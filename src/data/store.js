/**
 * NagarSewa
 * In-Memory Database Store (replaces MySQL/mysqli for AI Studio Node.js runtime)
 *
 * NOTE: Data is stored in memory and resets on server restart.
 */

import bcrypt from 'bcryptjs';

const nowIso = () => new Date().toISOString();
const daysAgoIso = (days, hour = 10, minute = 0) => {
  const d = new Date();
  d.setDate(d.getDate() - days);
  d.setHours(hour, minute, 0, 0);
  return d.toISOString();
};

// Seeded 14 wards matching admin/reports.php verbatim
export const wards = [
  { id: 1, ward_number: 1, ward_name: 'Godamchaur', is_active: 1 },
  { id: 2, ward_number: 2, ward_name: 'Bishankhunarayan', is_active: 1 },
  { id: 3, ward_number: 3, ward_name: 'Godawari', is_active: 1 },
  { id: 4, ward_number: 4, ward_name: 'Badikhel', is_active: 1 },
  { id: 5, ward_number: 5, ward_name: 'Lele', is_active: 1 },
  { id: 6, ward_number: 6, ward_name: 'Tikabhairav', is_active: 1 },
  { id: 7, ward_number: 7, ward_name: 'Devichaur', is_active: 1 },
  { id: 8, ward_number: 8, ward_name: 'Dukuchhap', is_active: 1 },
  { id: 9, ward_number: 9, ward_name: 'Champi', is_active: 1 },
  { id: 10, ward_number: 10, ward_name: 'Pyanggaun', is_active: 1 },
  { id: 11, ward_number: 11, ward_name: 'Kushlechaur', is_active: 1 },
  { id: 12, ward_number: 12, ward_name: 'Thecho', is_active: 1 },
  { id: 13, ward_number: 13, ward_name: 'Jharuwarasi', is_active: 1 },
  { id: 14, ward_number: 14, ward_name: 'Thaiba', is_active: 1 },
];

export const departments = [
  { id: 1, department_name: 'Roads & Infrastructure', is_active: 1 },
  { id: 2, department_name: 'Water Supply & Sanitation', is_active: 1 },
  { id: 3, department_name: 'Waste Management & Environment', is_active: 1 },
  { id: 4, department_name: 'Electricity & Street Lighting', is_active: 1 },
  { id: 5, department_name: 'Health & Public Welfare', is_active: 1 },
];

export const complaintCategories = [
  { id: 1, category_name: 'Road & Drainage', is_active: 1 },
  { id: 2, category_name: 'Drinking Water', is_active: 1 },
  { id: 3, category_name: 'Waste Collection', is_active: 1 },
  { id: 4, category_name: 'Street Lighting', is_active: 1 },
  { id: 5, category_name: 'Public Sanitation', is_active: 1 },
  { id: 6, category_name: 'Parks & Public Spaces', is_active: 1 },
];

// Default demo password for seeded accounts: Password@123
const demoHash = bcrypt.hashSync('Password@123', 10);

export const users = [
  {
    id: 1,
    full_name: 'Admin User',
    email: 'admin@nagarsewa.gov.np',
    phone: '9800000001',
    password_hash: demoHash,
    role: 'admin',
    ward_id: null,
    department_id: null,
    address: 'Godawari Municipality Office, Bajrabarahi',
    status: 'active',
    created_at: daysAgoIso(120, 9, 0),
  },
  {
    id: 2,
    full_name: 'Sita Sharma',
    email: 'ward3@nagarsewa.gov.np',
    phone: '9800000002',
    password_hash: demoHash,
    role: 'ward_officer',
    ward_id: 3,
    department_id: null,
    address: 'Ward 3 Office, Godawari',
    status: 'active',
    created_at: daysAgoIso(110, 9, 30),
  },
  {
    id: 3,
    full_name: 'Ram Bahadur Thapa',
    email: 'roads@nagarsewa.gov.np',
    phone: '9800000003',
    password_hash: demoHash,
    role: 'department_staff',
    ward_id: null,
    department_id: 1,
    address: 'Roads & Infrastructure Unit, Lalitpur',
    status: 'active',
    created_at: daysAgoIso(100, 10, 15),
  },
  {
    id: 4,
    full_name: 'Prakash Maharjan',
    email: 'water@nagarsewa.gov.np',
    phone: '9800000004',
    password_hash: demoHash,
    role: 'department_staff',
    ward_id: null,
    department_id: 2,
    address: 'Water Supply Unit, Godawari',
    status: 'active',
    created_at: daysAgoIso(95, 11, 0),
  },
  {
    id: 5,
    full_name: 'Aarav Adhikari',
    email: 'citizen@nagarsewa.gov.np',
    phone: '9841234567',
    password_hash: demoHash,
    role: 'citizen',
    ward_id: 3,
    department_id: null,
    address: 'Taukhel Chowk, Godawari Ward 3',
    status: 'active',
    created_at: daysAgoIso(80, 14, 20),
  },
  {
    id: 6,
    full_name: 'Sunita Tamang',
    email: 'sunita.tamang@example.com',
    phone: '9841987654',
    password_hash: demoHash,
    role: 'citizen',
    ward_id: 12,
    department_id: null,
    address: 'Thecho Main Road, Ward 12',
    status: 'active',
    created_at: daysAgoIso(65, 12, 45),
  },
];

export const complaints = [
  {
    id: 1,
    complaint_number: 'NS-20261201-A87ED6FB',
    citizen_id: 5,
    ward_id: 3,
    category_id: 1,
    title: 'Damaged road surface near Taukhel Chowk',
    description:
      'Heavy monsoon runoff has washed away the asphalt section near Taukhel Chowk, creating deep potholes that disrupt morning buses and pose a hazard to motorcyclists.',
    location: 'Taukhel Chowk, near the local bus stop, Godawari',
    image_path: 'uploads/complaints/complaint_1_a87ed6fbea44001ca154f582.jpg',
    latitude: '27.5964200',
    longitude: '85.3778100',
    priority: 'high',
    status: 'in_progress',
    created_at: daysAgoIso(18, 9, 15),
    updated_at: daysAgoIso(4, 15, 30),
  },
  {
    id: 2,
    complaint_number: 'NS-20261209-4C19B20D',
    citizen_id: 5,
    ward_id: 3,
    category_id: 4,
    title: 'Streetlights not working along Botanical Garden Road',
    description:
      'Three consecutive streetlight poles along the pathway leading to the Godawari Botanical Garden have been out for over a week, making evening commutes unsafe.',
    location: 'Botanical Garden Road, Ward 3',
    image_path: null,
    latitude: '27.5931500',
    longitude: '85.3824000',
    priority: 'medium',
    status: 'assigned',
    created_at: daysAgoIso(10, 17, 45),
    updated_at: daysAgoIso(6, 11, 20),
  },
  {
    id: 3,
    complaint_number: 'NS-20261214-7F3E901A',
    citizen_id: 5,
    ward_id: 3,
    category_id: 2,
    title: 'Drinking water pipeline leakage near Health Post',
    description:
      'Clean drinking water is leaking continuously from a cracked joint on the main distribution pipe beside the ward health post, reducing supply pressure for nearby households.',
    location: 'Near Ward 3 Health Post, Godawari',
    image_path: null,
    latitude: '27.5912800',
    longitude: '85.3754200',
    priority: 'urgent',
    status: 'resolved',
    created_at: daysAgoIso(25, 8, 10),
    updated_at: daysAgoIso(2, 16, 40),
  },
  {
    id: 4,
    complaint_number: 'NS-20261218-91D2C5AB',
    citizen_id: 5,
    ward_id: 3,
    category_id: 3,
    title: 'Uncollected waste pile behind community hall',
    description:
      'Waste collection has been delayed for five days behind the Godawari community hall, causing foul odor and attracting stray animals.',
    location: 'Behind Community Hall, Ward 3',
    image_path: null,
    latitude: null,
    longitude: null,
    priority: 'medium',
    status: 'submitted',
    created_at: daysAgoIso(2, 10, 5),
    updated_at: daysAgoIso(2, 10, 5),
  },
  {
    id: 5,
    complaint_number: 'NS-20261120-2E68F412',
    citizen_id: 6,
    ward_id: 12,
    category_id: 5,
    title: 'Blocked stormwater drain near Thecho Bazaar',
    description:
      'The concrete drainage channel along the main market area in Thecho is blocked by silt and plastic debris, causing waterlogging whenever it rains.',
    location: 'Thecho Bazaar Main Road, Ward 12',
    image_path: null,
    latitude: '27.6249000',
    longitude: '85.3215000',
    priority: 'high',
    status: 'closed',
    created_at: daysAgoIso(40, 11, 0),
    updated_at: daysAgoIso(15, 14, 0),
  },
];

export const complaintImages = [
  {
    id: 1,
    complaint_id: 1,
    image_path: 'uploads/complaints/complaint_1_a87ed6fbea44001ca154f582.jpg',
    created_at: daysAgoIso(18, 9, 15),
  },
];

export const complaintAssignments = [
  {
    id: 1,
    complaint_id: 1,
    department_id: 1,
    assigned_to: 3,
    assigned_by: 2,
    assignment_note: 'Please inspect the pothole depth and arrange patching material.',
    assigned_at: daysAgoIso(14, 10, 0),
  },
  {
    id: 2,
    complaint_id: 2,
    department_id: 1,
    assigned_to: null,
    assigned_by: 2,
    assignment_note: 'Coordinate with electrical maintenance to inspect poles 4, 5, and 6.',
    assigned_at: daysAgoIso(6, 11, 20),
  },
  {
    id: 3,
    complaint_id: 3,
    department_id: 2,
    assigned_to: 4,
    assigned_by: 2,
    assignment_note: 'Urgent water leakage; dispatch technician team immediately.',
    assigned_at: daysAgoIso(22, 9, 0),
  },
  {
    id: 4,
    complaint_id: 5,
    department_id: 1,
    assigned_to: 3,
    assigned_by: 1,
    assignment_note: 'Clear blockage before next rain forecast.',
    assigned_at: daysAgoIso(35, 13, 30),
  },
];

export const complaintUpdates = [
  {
    id: 1,
    complaint_id: 1,
    updated_by: 5,
    old_status: null,
    new_status: 'submitted',
    update_message: 'Complaint submitted by citizen.',
    image_path: null,
    created_at: daysAgoIso(18, 9, 15),
  },
  {
    id: 2,
    complaint_id: 1,
    updated_by: 2,
    old_status: 'submitted',
    new_status: 'assigned',
    update_message:
      'Complaint forwarded to the selected department. Note: Please inspect the pothole depth and arrange patching material.',
    image_path: null,
    created_at: daysAgoIso(14, 10, 0),
  },
  {
    id: 3,
    complaint_id: 1,
    updated_by: 3,
    old_status: 'assigned',
    new_status: 'in_progress',
    update_message: 'Field team inspected the site and began base gravel leveling work.',
    image_path: null,
    created_at: daysAgoIso(4, 15, 30),
  },
  {
    id: 4,
    complaint_id: 2,
    updated_by: 5,
    old_status: null,
    new_status: 'submitted',
    update_message: 'Complaint submitted by citizen.',
    image_path: null,
    created_at: daysAgoIso(10, 17, 45),
  },
  {
    id: 5,
    complaint_id: 2,
    updated_by: 2,
    old_status: 'submitted',
    new_status: 'assigned',
    update_message:
      'Complaint forwarded to the selected department. Note: Coordinate with electrical maintenance to inspect poles 4, 5, and 6.',
    image_path: null,
    created_at: daysAgoIso(6, 11, 20),
  },
  {
    id: 6,
    complaint_id: 3,
    updated_by: 5,
    old_status: null,
    new_status: 'submitted',
    update_message: 'Complaint submitted by citizen.',
    image_path: null,
    created_at: daysAgoIso(25, 8, 10),
  },
  {
    id: 7,
    complaint_id: 3,
    updated_by: 2,
    old_status: 'submitted',
    new_status: 'assigned',
    update_message: 'Complaint forwarded to Water Supply & Sanitation.',
    image_path: null,
    created_at: daysAgoIso(22, 9, 0),
  },
  {
    id: 8,
    complaint_id: 3,
    updated_by: 4,
    old_status: 'assigned',
    new_status: 'in_progress',
    update_message: 'Replacement coupling procured and excavation completed.',
    image_path: null,
    created_at: daysAgoIso(10, 13, 0),
  },
  {
    id: 9,
    complaint_id: 3,
    updated_by: 4,
    old_status: 'in_progress',
    new_status: 'resolved',
    update_message: 'Pipe joint replaced and pressure tested with no remaining leaks.',
    image_path: null,
    created_at: daysAgoIso(2, 16, 40),
  },
  {
    id: 10,
    complaint_id: 4,
    updated_by: 5,
    old_status: null,
    new_status: 'submitted',
    update_message: 'Complaint submitted by citizen.',
    image_path: null,
    created_at: daysAgoIso(2, 10, 5),
  },
  {
    id: 11,
    complaint_id: 5,
    updated_by: 6,
    old_status: null,
    new_status: 'submitted',
    update_message: 'Complaint submitted by citizen.',
    image_path: null,
    created_at: daysAgoIso(40, 11, 0),
  },
  {
    id: 12,
    complaint_id: 5,
    updated_by: 2,
    old_status: 'resolved',
    new_status: 'closed',
    update_message: 'Resolution verified and complaint closed. Drain flows freely after cleaning.',
    image_path: null,
    created_at: daysAgoIso(15, 14, 0),
  },
];

export const feedback = [
  {
    id: 1,
    complaint_id: 5,
    citizen_id: 6,
    rating: 5,
    comment: 'Quick cleanup by the municipal crew. Thank you for the timely response.',
    created_at: daysAgoIso(12, 10, 20),
  },
];

export const notifications = [
  {
    id: 1,
    user_id: 5,
    title: 'Complaint Progress Updated',
    message: 'Your complaint NS-20261201-A87ED6FB has been updated to In Progress.',
    is_read: 0,
    created_at: daysAgoIso(4, 15, 30),
  },
  {
    id: 2,
    user_id: 5,
    title: 'Complaint Progress Updated',
    message: 'Your complaint NS-20261214-7F3E901A has been updated to Resolved.',
    is_read: 0,
    created_at: daysAgoIso(2, 16, 40),
  },
  {
    id: 3,
    user_id: 5,
    title: 'Complaint Forwarded',
    message: 'Your complaint NS-20261209-4C19B20D has been forwarded to the concerned department.',
    is_read: 1,
    created_at: daysAgoIso(6, 11, 20),
  },
  {
    id: 4,
    user_id: 2,
    title: 'Resolution Pending Verification',
    message: 'Complaint NS-20261214-7F3E901A has been marked resolved and awaits ward verification.',
    is_read: 0,
    created_at: daysAgoIso(2, 16, 45),
  },
  {
    id: 5,
    user_id: 3,
    title: 'New Department Complaint',
    message: 'Complaint NS-20261209-4C19B20D has been forwarded to your department.',
    is_read: 0,
    created_at: daysAgoIso(6, 11, 21),
  },
];

export const auditLogs = [
  {
    id: 1,
    actor_user_id: 5,
    action: 'complaint_submitted',
    entity_type: 'complaint',
    entity_id: 1,
    details: 'Citizen submitted complaint NS-20261201-A87ED6FB.',
    ip_address: '127.0.0.1',
    created_at: daysAgoIso(18, 9, 15),
  },
  {
    id: 2,
    actor_user_id: 2,
    action: 'assign_complaint',
    entity_type: 'complaint',
    entity_id: 1,
    details: 'Complaint forwarded to department ID: 1',
    ip_address: '127.0.0.1',
    created_at: daysAgoIso(14, 10, 0),
  },
  {
    id: 3,
    actor_user_id: 3,
    action: 'complaint_status_updated',
    entity_type: 'complaint',
    entity_id: 1,
    details: 'Status changed from assigned to in_progress',
    ip_address: '127.0.0.1',
    created_at: daysAgoIso(4, 15, 30),
  },
  {
    id: 4,
    actor_user_id: 4,
    action: 'complaint_status_updated',
    entity_type: 'complaint',
    entity_id: 3,
    details: 'Status changed from in_progress to resolved',
    ip_address: '127.0.0.1',
    created_at: daysAgoIso(2, 16, 40),
  },
  {
    id: 5,
    actor_user_id: 6,
    action: 'feedback_submitted',
    entity_type: 'complaint',
    entity_id: 5,
    details: 'Citizen submitted complaint feedback.',
    ip_address: '127.0.0.1',
    created_at: daysAgoIso(12, 10, 20),
  },
];

let nextIds = {
  users: users.length + 1,
  complaints: complaints.length + 1,
  complaintImages: complaintImages.length + 1,
  complaintAssignments: complaintAssignments.length + 1,
  complaintUpdates: complaintUpdates.length + 1,
  feedback: feedback.length + 1,
  notifications: notifications.length + 1,
  auditLogs: auditLogs.length + 1,
};

export function getNextId(table) {
  const id = nextIds[table];
  nextIds[table] = id + 1;
  return id;
}

export function getWardById(id) {
  return wards.find((w) => w.id === Number(id)) || null;
}

export function getActiveWards() {
  return wards.filter((w) => w.is_active === 1).sort((a, b) => a.ward_number - b.ward_number);
}

export function getDepartmentById(id) {
  return departments.find((d) => d.id === Number(id)) || null;
}

export function getActiveDepartments() {
  return departments
    .filter((d) => d.is_active === 1)
    .sort((a, b) => a.department_name.localeCompare(b.department_name));
}

export function getCategoryById(id) {
  return complaintCategories.find((c) => c.id === Number(id)) || null;
}

export function getActiveCategories() {
  return complaintCategories
    .filter((c) => c.is_active === 1)
    .sort((a, b) => a.category_name.localeCompare(b.category_name));
}

export function getUserById(id) {
  return users.find((u) => u.id === Number(id)) || null;
}

export function getUserByEmail(email) {
  const normalized = String(email || '').trim().toLowerCase();
  return users.find((u) => u.email.toLowerCase() === normalized) || null;
}

export function getLatestAssignment(complaintId) {
  const matches = complaintAssignments
    .filter((ca) => ca.complaint_id === Number(complaintId))
    .sort((a, b) => b.id - a.id);
  return matches[0] || null;
}

export function getLatestAssignmentsMap() {
  const map = new Map();
  for (const ca of complaintAssignments) {
    const existing = map.get(ca.complaint_id);
    if (!existing || ca.id > existing.id) {
      map.set(ca.complaint_id, ca);
    }
  }
  return map;
}

export function addNotification(userId, title, message) {
  const record = {
    id: getNextId('notifications'),
    user_id: Number(userId),
    title,
    message,
    is_read: 0,
    created_at: nowIso(),
  };
  notifications.push(record);
  return record;
}

export function addAuditLog(actorUserId, action, entityType = null, entityId = null, details = null, ipAddress = null) {
  const record = {
    id: getNextId('auditLogs'),
    actor_user_id: actorUserId ? Number(actorUserId) : null,
    action,
    entity_type: entityType,
    entity_id: entityId !== null && entityId !== undefined ? Number(entityId) : null,
    details,
    ip_address: ipAddress,
    created_at: nowIso(),
  };
  auditLogs.push(record);
  return record;
}
