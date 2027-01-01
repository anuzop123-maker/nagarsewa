import express from 'express';
import bcrypt from 'bcryptjs';
import { getUserByEmail } from '../data/store.js';
import {
  verifyCsrfToken,
  clearUserSession,
  redirectByRole,
  logAudit,
} from '../middleware/auth.js';
import { isValidEmail } from '../utils/helpers.js';

const router = express.Router();

// Main entry point (index.php)
function handleIndex(req, res) {
  if (req.session?.user_id && req.session?.role) {
    return redirectByRole(req, res);
  }
  return res.redirect('/login.php');
}

router.get('/', handleIndex);
router.get('/index.php', handleIndex);

// Login GET
router.get('/login.php', (req, res) => {
  if (req.session?.user_id) {
    return redirectByRole(req, res);
  }
  const success =
    req.query.registered === '1'
      ? 'Your citizen account has been created successfully. You can now sign in.'
      : '';
  return res.render('login', {
    error: '',
    success,
    email: '',
  });
});

// Login POST
router.post('/login.php', async (req, res) => {
  if (req.session?.user_id) {
    return redirectByRole(req, res);
  }

  let error = '';
  const email = String(req.body?.email || '').trim().toLowerCase();
  const password = String(req.body?.password || '');

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    error = 'Invalid request. Please refresh the page and try again.';
  } else if (!email || !password) {
    error = 'Please enter your email address and password.';
  } else if (!isValidEmail(email)) {
    error = 'Please enter a valid email address.';
  } else {
    try {
      const user = getUserByEmail(email);
      const validPassword = user ? await bcrypt.compare(password, user.password_hash) : false;

      if (!user || !validPassword) {
        error = 'Incorrect email address or password.';
      } else if (user.status !== 'active') {
        error = 'Your account is inactive. Please contact the municipality administrator.';
      } else {
        req.session.regenerate((err) => {
          if (err) {
            return res.render('login', {
              error: 'Unable to process login. Please try again later.',
              success: '',
              email,
            });
          }

          req.session.user_id = Number(user.id);
          req.session.full_name = user.full_name;
          req.session.email = user.email;
          req.session.role = user.role;
          req.session.ward_id = user.ward_id !== null ? Number(user.ward_id) : null;
          req.session.department_id =
            user.department_id !== null ? Number(user.department_id) : null;

          logAudit(req, 'user_login', 'user', Number(user.id), 'User logged into NagarSewa.');

          return redirectByRole(req, res);
        });
        return;
      }
    } catch (err) {
      console.error('NagarSewa login error:', err);
      error = 'Unable to process login. Please try again later.';
    }
  }

  return res.render('login', {
    error,
    success: '',
    email,
  });
});

// Logout POST (matches logout.php)
router.get('/logout.php', (req, res) => {
  res.status(405).send('Method not allowed.');
});

router.post('/logout.php', async (req, res) => {
  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    res.status(403).send('Invalid security token. Please refresh and try again.');
    return;
  }
  await clearUserSession(req, res);
  res.redirect('/login.php');
});

export default router;
