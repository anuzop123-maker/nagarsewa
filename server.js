import express from 'express';
import session from 'express-session';
import path from 'path';
import { fileURLToPath } from 'url';

import {
  APP_CONFIG,
  ROLE_LABELS,
  NAVIGATION,
  statusLabel,
  sanitizeStatusClass,
  capitalize,
  nl2brEscaped,
  escapeHtml,
  formatDateShort,
  formatDateYmd,
  formatDateTime,
  formatDateTime24,
  formatMonthLabel,
} from './src/utils/helpers.js';
import { ensureCsrfToken } from './src/middleware/auth.js';

import authRoutes from './src/routes/auth.js';
import citizenRoutes from './src/routes/citizen.js';
import wardRoutes from './src/routes/ward.js';
import departmentRoutes from './src/routes/department.js';
import adminRoutes from './src/routes/admin.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = Number(process.env.PORT || 3000);
const HOST = process.env.HOST || '0.0.0.0';

app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

// Body parsing
app.use(express.urlencoded({ extended: true }));
app.use(express.json());

// Static assets and uploaded complaint photos
app.use('/assets', express.static(path.join(__dirname, 'assets')));
app.use('/uploads', express.static(path.join(__dirname, 'uploads')));

// Session middleware (in-memory store for AI Studio Node.js runtime)
app.use(
  session({
    secret: process.env.SESSION_SECRET || 'nagarsewa-dev-session-secret-change-in-production',
    resave: false,
    saveUninitialized: false,
    cookie: {
      httpOnly: true,
      sameSite: 'lax',
      secure: false,
      path: '/',
    },
  })
);

// Shared view locals
app.use((req, res, next) => {
  const role = req.session?.role || '';
  const fullName = req.session?.full_name || 'User';

  res.locals.appName = APP_CONFIG.APP_NAME;
  res.locals.appUrl = '';
  res.locals.municipalityName = APP_CONFIG.MUNICIPALITY_NAME;
  res.locals.municipalityDistrict = APP_CONFIG.MUNICIPALITY_DISTRICT;
  res.locals.currentYear = new Date().getFullYear();
  res.locals.currentRole = role;
  res.locals.currentUser = fullName;
  res.locals.roleLabel = ROLE_LABELS[role] || 'User';
  res.locals.menuItems = NAVIGATION[role] || [];
  res.locals.pageTitle = 'Dashboard';
  res.locals.activePage = 'dashboard';
  res.locals.csrfToken = () => ensureCsrfToken(req);

  // Template helpers matching original PHP helpers
  res.locals.e = escapeHtml;
  res.locals.nl2br = nl2brEscaped;
  res.locals.statusLabel = statusLabel;
  res.locals.sanitizeStatusClass = sanitizeStatusClass;
  res.locals.capitalize = capitalize;
  res.locals.formatDateShort = formatDateShort;
  res.locals.formatDateYmd = formatDateYmd;
  res.locals.formatDateTime = formatDateTime;
  res.locals.formatDateTime24 = formatDateTime24;
  res.locals.formatMonthLabel = formatMonthLabel;

  next();
});

// Mount routes
app.use('/', authRoutes);
app.use('/citizen', citizenRoutes);
app.use('/ward', wardRoutes);
app.use('/department', departmentRoutes);
app.use('/admin', adminRoutes);

// Convenience extensionless redirects
app.get('/login', (req, res) => res.redirect('/login.php'));
app.get('/register', (req, res) => res.redirect('/citizen/register.php'));

// 404 handler
app.use((req, res) => {
  res.status(404).send('Page not found.');
});

// Error handler
app.use((err, req, res, _next) => {
  console.error('NagarSewa server error:', err);
  res.status(500).send('Internal server error. Please try again later.');
});

app.listen(PORT, HOST, () => {
  console.log(`NagarSewa server running at http://${HOST}:${PORT}`);
});
