/**
 * NagarSewa
 * Application Configuration Constants and Formatting Helpers
 */

export const APP_CONFIG = {
  APP_NAME: process.env.APP_NAME || 'NagarSewa',
  APP_VERSION: '1.0.0',
  MUNICIPALITY_NAME: 'Godawari Municipality',
  MUNICIPALITY_DISTRICT: 'Lalitpur',
  MUNICIPALITY_PROVINCE: 'Bagmati Province',
  MUNICIPALITY_COUNTRY: 'Nepal',
  TIMEZONE: 'Asia/Kathmandu',
};

export const ROLE_LABELS = {
  admin: 'Administrator',
  citizen: 'Citizen',
  ward_officer: 'Ward Officer',
  department_staff: 'Department Staff',
};

export const NAVIGATION = {
  admin: [
    { key: 'dashboard', label: 'Dashboard', url: '/admin/dashboard.php', icon: '⌂' },
    { key: 'complaints', label: 'Complaints', url: '/admin/complaints.php', icon: '▤' },
    { key: 'users', label: 'User Management', url: '/admin/users.php', icon: '♙' },
    { key: 'reports', label: 'Reports & Analytics', url: '/admin/reports.php', icon: '▥' },
    { key: 'audit-logs', label: 'Audit Logs', url: '/admin/audit-logs.php', icon: '◷' },
  ],
  citizen: [
    { key: 'dashboard', label: 'Dashboard', url: '/citizen/dashboard.php', icon: '⌂' },
    { key: 'submit-complaint', label: 'Submit Complaint', url: '/citizen/submit-complaint.php', icon: '+' },
    { key: 'my-complaints', label: 'My Complaints', url: '/citizen/my-complaints.php', icon: '▤' },
    { key: 'notifications', label: 'Notifications', url: '/citizen/notifications.php', icon: '♧' },
  ],
  ward_officer: [
    { key: 'dashboard', label: 'Dashboard', url: '/ward/dashboard.php', icon: '⌂' },
    { key: 'complaints', label: 'Ward Complaints', url: '/ward/complaints.php', icon: '▤' },
    { key: 'notifications', label: 'Notifications', url: '/ward/notifications.php', icon: '♧' },
  ],
  department_staff: [
    { key: 'dashboard', label: 'Dashboard', url: '/department/dashboard.php', icon: '⌂' },
    { key: 'complaints', label: 'Assigned Complaints', url: '/department/complaints.php', icon: '▤' },
    { key: 'notifications', label: 'Notifications', url: '/department/notifications.php', icon: '♧' },
  ],
};

export function isValidEmail(email) {
  return typeof email === 'string' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

export function isSafeComplaintImage(imagePath) {
  const pathStr = String(imagePath || '');
  return (
    pathStr !== '' &&
    pathStr.startsWith('uploads/complaints/') &&
    !pathStr.includes('..') &&
    !/[\x00-\x1F\x7F]/.test(pathStr)
  );
}

export function statusLabel(status) {
  const s = String(status || '').trim();
  if (!s) return 'Unknown';
  return s
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (ch) => ch.toUpperCase());
}

export function sanitizeStatusClass(status) {
  return String(status || '').replace(/[^a-z_]/g, '');
}

export function capitalize(value) {
  const s = String(value || '');
  if (!s) return '';
  return s.charAt(0).toUpperCase() + s.slice(1);
}

export function nl2brEscaped(value) {
  return escapeHtml(value).replace(/\r?\n/g, '<br>');
}

export function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function formatDateShort(dateInput) {
  if (!dateInput) return 'Unavailable';
  const d = dateInput instanceof Date ? dateInput : new Date(dateInput);
  if (Number.isNaN(d.getTime())) return 'Unavailable';
  const day = String(d.getDate()).padStart(2, '0');
  const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  return `${day} ${monthNames[d.getMonth()]} ${d.getFullYear()}`;
}

export function formatDateYmd(dateInput) {
  if (!dateInput) return 'Unavailable';
  const d = dateInput instanceof Date ? dateInput : new Date(dateInput);
  if (Number.isNaN(d.getTime())) return 'Unavailable';
  const year = d.getFullYear();
  const month = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

export function formatDateTime(dateInput) {
  if (!dateInput) return 'Unavailable';
  const d = dateInput instanceof Date ? dateInput : new Date(dateInput);
  if (Number.isNaN(d.getTime())) return 'Unavailable';
  const day = String(d.getDate()).padStart(2, '0');
  const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  let hours = d.getHours();
  const minutes = String(d.getMinutes()).padStart(2, '0');
  const ampm = hours >= 12 ? 'PM' : 'AM';
  hours = hours % 12 || 12;
  return `${day} ${monthNames[d.getMonth()]} ${d.getFullYear()}, ${String(hours).padStart(2, '0')}:${minutes} ${ampm}`;
}

export function formatDateTime24(dateInput) {
  if (!dateInput) return 'Unavailable';
  const d = dateInput instanceof Date ? dateInput : new Date(dateInput);
  if (Number.isNaN(d.getTime())) return 'Unavailable';
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  const h = String(d.getHours()).padStart(2, '0');
  const min = String(d.getMinutes()).padStart(2, '0');
  return `${y}-${m}-${day} ${h}:${min}`;
}

export function formatMonthLabel(monthKey) {
  const parts = String(monthKey || '').split('-');
  if (parts.length !== 2) return monthKey;
  const year = Number(parts[0]);
  const monthIndex = Number(parts[1]) - 1;
  const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  if (!monthNames[monthIndex]) return monthKey;
  return `${monthNames[monthIndex]} ${year}`;
}

export function isValidDateYmd(dateStr) {
  if (typeof dateStr !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
    return false;
  }
  const [y, m, d] = dateStr.split('-').map(Number);
  const dt = new Date(Date.UTC(y, m - 1, d));
  return (
    dt.getUTCFullYear() === y &&
    dt.getUTCMonth() === m - 1 &&
    dt.getUTCDate() === d
  );
}

export function buildGoogleMapsUrl(latitude, longitude, locationFallback) {
  const hasCoordinates =
    latitude !== null &&
    latitude !== undefined &&
    latitude !== '' &&
    longitude !== null &&
    longitude !== undefined &&
    longitude !== '' &&
    Number.isFinite(Number(latitude)) &&
    Number.isFinite(Number(longitude)) &&
    Number(latitude) >= -90 &&
    Number(latitude) <= 90 &&
    Number(longitude) >= -180 &&
    Number(longitude) <= 180;

  if (hasCoordinates) {
    return {
      hasCoordinates: true,
      url:
        'https://www.google.com/maps/search/?api=1&query=' +
        encodeURIComponent(`${latitude},${longitude}`),
    };
  }

  if (locationFallback) {
    return {
      hasCoordinates: false,
      url:
        'https://www.google.com/maps/search/?api=1&query=' +
        encodeURIComponent(`${locationFallback}, Godawari, Lalitpur, Nepal`),
    };
  }

  return { hasCoordinates: false, url: '' };
}

export function parsePositiveInt(val) {
  if (val === undefined || val === null || val === '') return null;
  const s = String(val).trim();
  if (!/^\d+$/.test(s)) return null;
  const num = Number(s);
  if (!Number.isSafeInteger(num) || num < 1) return null;
  return num;
}

export const PRIORITY_ORDER = {
  urgent: 0,
  high: 1,
  medium: 2,
  low: 3,
};
