/**
 * NagarSewa
 * Authentication, Role Guards, and CSRF Helpers
 */

import crypto from 'crypto';
import { getUserById, addAuditLog } from '../data/store.js';

export const ALLOWED_ROLES = ['citizen', 'admin', 'ward_officer', 'department_staff'];

export function ensureCsrfToken(req) {
  if (!req.session.csrf_token) {
    req.session.csrf_token = crypto.randomBytes(32).toString('hex');
  }
  return req.session.csrf_token;
}

export function verifyCsrfToken(req, submittedToken) {
  if (
    typeof submittedToken !== 'string' ||
    typeof req.session?.csrf_token !== 'string' ||
    req.session.csrf_token.length === 0
  ) {
    return false;
  }
  const a = Buffer.from(req.session.csrf_token, 'utf8');
  const b = Buffer.from(submittedToken, 'utf8');
  if (a.length !== b.length) return false;
  return crypto.timingSafeEqual(a, b);
}

export function clearUserSession(req, res) {
  return new Promise((resolve) => {
    if (!req.session) {
      res.clearCookie('connect.sid');
      return resolve();
    }
    req.session.destroy(() => {
      res.clearCookie('connect.sid');
      resolve();
    });
  });
}

export function getDashboardPath(role) {
  const dashboards = {
    admin: '/admin/dashboard.php',
    citizen: '/citizen/dashboard.php',
    ward_officer: '/ward/dashboard.php',
    department_staff: '/department/dashboard.php',
  };
  return dashboards[role] || '/login.php';
}

export function redirectByRole(req, res) {
  const role = req.session?.role || '';
  return res.redirect(getDashboardPath(role));
}

export function requireLogin(req, res, next) {
  const userId = Number(req.session?.user_id || 0);
  const sessionRole = req.session?.role || '';

  if (!userId || !ALLOWED_ROLES.includes(sessionRole)) {
    clearUserSession(req, res).then(() => res.redirect('/login.php'));
    return;
  }

  const account = getUserById(userId);
  if (!account || account.status !== 'active' || account.role !== sessionRole) {
    clearUserSession(req, res).then(() => res.redirect('/login.php'));
    return;
  }

  req.currentUser = account;
  next();
}

export function requireRole(role) {
  return (req, res, next) => {
    requireLogin(req, res, () => {
      if (req.session?.role !== role) {
        res.status(403).send('Access denied.');
        return;
      }
      next();
    });
  };
}

export function logAudit(req, action, entityType = null, entityId = null, details = null) {
  const actorId = req.session?.user_id ? Number(req.session.user_id) : null;
  const ipAddress = req.ip || req.socket?.remoteAddress || null;
  return addAuditLog(actorId, action, entityType, entityId, details, ipAddress);
}
