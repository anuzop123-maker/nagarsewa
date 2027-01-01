import express from 'express';
import bcrypt from 'bcryptjs';
import crypto from 'crypto';
import fs from 'fs';
import path from 'path';
import multer from 'multer';
import { fileURLToPath } from 'url';

import {
  getActiveWards,
  getActiveCategories,
  getWardById,
  getCategoryById,
  getDepartmentById,
  getUserById,
  getUserByEmail,
  getLatestAssignment,
  complaints,
  complaintImages,
  complaintUpdates,
  feedback,
  notifications,
  users,
  getNextId,
} from '../data/store.js';
import {
  requireRole,
  verifyCsrfToken,
  redirectByRole,
  logAudit,
} from '../middleware/auth.js';
import {
  isValidEmail,
  isSafeComplaintImage,
  buildGoogleMapsUrl,
  parsePositiveInt,
} from '../utils/helpers.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const uploadsDir = path.resolve(__dirname, '../../uploads/complaints');

if (!fs.existsSync(uploadsDir)) {
  fs.mkdirSync(uploadsDir, { recursive: true });
}

const allowedMimeToExt = {
  'image/jpeg': 'jpg',
  'image/png': 'png',
  'image/webp': 'webp',
};

const upload = multer({
  storage: multer.diskStorage({
    destination: (_req, _file, cb) => cb(null, uploadsDir),
    filename: (_req, file, cb) => {
      const ext = allowedMimeToExt[file.mimetype] || 'bin';
      cb(null, `tmp_${Date.now()}_${crypto.randomBytes(6).toString('hex')}.${ext}`);
    },
  }),
  limits: {
    fileSize: 5 * 1024 * 1024,
    files: 3,
  },
  fileFilter: (_req, file, cb) => {
    if (!allowedMimeToExt[file.mimetype]) {
      cb(new Error('Only JPG, PNG, and WEBP photographs are allowed.'));
      return;
    }
    cb(null, true);
  },
});

const router = express.Router();

// Citizen Registration GET
router.get('/register.php', (req, res) => {
  if (req.session?.user_id) {
    return redirectByRole(req, res);
  }
  res.render('citizen/register', {
    errors: [],
    fullName: '',
    email: '',
    phone: '',
    address: '',
    wardId: '',
    wards: getActiveWards(),
  });
});

// Citizen Registration POST
router.post('/register.php', async (req, res) => {
  if (req.session?.user_id) {
    return redirectByRole(req, res);
  }

  const wards = getActiveWards();
  const errors = [];
  const fullName = String(req.body?.full_name || '').trim();
  const email = String(req.body?.email || '').trim().toLowerCase();
  const phone = String(req.body?.phone || '').trim();
  const address = String(req.body?.address || '').trim();
  const wardId = String(req.body?.ward_id || '').trim();
  const password = String(req.body?.password || '');
  const confirmPassword = String(req.body?.confirm_password || '');

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    errors.push('Your security token is invalid. Please refresh the page and try again.');
  } else {
    if (fullName.length < 3 || fullName.length > 100) {
      errors.push('Full name must contain between 3 and 100 characters.');
    }
    if (!isValidEmail(email) || email.length > 150) {
      errors.push('Please enter a valid email address.');
    }
    if (!/^[0-9+\-\s]{7,20}$/.test(phone)) {
      errors.push('Please enter a valid phone number.');
    }
    if (!address || address.length > 255) {
      errors.push('Please enter your address (maximum 255 characters).');
    }
    const wardNumber = parsePositiveInt(wardId);
    const wardObj = wardNumber ? getWardById(wardNumber) : null;
    if (!wardObj || wardObj.is_active !== 1) {
      errors.push('Please select a valid ward.');
    }
    if (password.length < 8) {
      errors.push('Password must contain at least 8 characters.');
    }
    if (password !== confirmPassword) {
      errors.push('Password and confirmation password do not match.');
    }
    if (errors.length === 0 && getUserByEmail(email)) {
      errors.push('An account with this email address already exists.');
    }

    if (errors.length === 0) {
      try {
        const passwordHash = await bcrypt.hash(password, 10);
        const newUserId = getNextId('users');
        users.push({
          id: newUserId,
          full_name: fullName,
          email,
          phone,
          password_hash: passwordHash,
          role: 'citizen',
          ward_id: wardNumber,
          department_id: null,
          address,
          status: 'active',
          created_at: new Date().toISOString(),
        });

        logAudit(req, 'citizen_registered', 'user', newUserId, 'New citizen account registered.');
        return res.redirect('/login.php?registered=1');
      } catch (err) {
        console.error('NagarSewa registration error:', err);
        errors.push('Registration could not be completed. Please try again.');
      }
    }
  }

  return res.render('citizen/register', {
    errors,
    fullName,
    email,
    phone,
    address,
    wardId,
    wards,
  });
});

// Citizen Dashboard
router.get('/dashboard.php', requireRole('citizen'), (req, res) => {
  const userId = Number(req.session.user_id);
  const mine = complaints.filter((c) => c.citizen_id === userId);

  const stats = {
    total: mine.length,
    pending: mine.filter((c) =>
      ['submitted', 'under_review', 'assigned', 'in_progress'].includes(c.status)
    ).length,
    resolved: mine.filter((c) => c.status === 'resolved').length,
    closed: mine.filter((c) => c.status === 'closed').length,
  };

  const recentComplaints = mine
    .slice()
    .sort((a, b) => {
      const t = new Date(b.created_at) - new Date(a.created_at);
      return t !== 0 ? t : b.id - a.id;
    })
    .slice(0, 5)
    .map((c) => ({
      ...c,
      category_name: getCategoryById(c.category_id)?.category_name || 'Uncategorized',
    }));

  res.render('citizen/dashboard', {
    pageTitle: 'Citizen Dashboard',
    activePage: 'dashboard',
    stats,
    recentComplaints,
  });
});

// Submit Complaint GET
router.get('/submit-complaint.php', requireRole('citizen'), (req, res) => {
  res.render('citizen/submit-complaint', {
    pageTitle: 'Submit a Complaint',
    activePage: 'submit-complaint',
    errors: [],
    formData: {
      ward_id: '',
      category_id: '',
      title: '',
      description: '',
      location: '',
      latitude: '',
      longitude: '',
    },
    wards: getActiveWards(),
    categories: getActiveCategories(),
  });
});

// Submit Complaint POST
router.post('/submit-complaint.php', requireRole('citizen'), (req, res) => {
  const handler = upload.array('images[]', 3);

  handler(req, res, (uploadErr) => {
    // Also support field name 'images' in case sent without brackets
    const cleanupUploaded = () => {
      if (Array.isArray(req.files)) {
        for (const f of req.files) {
          if (f.path && fs.existsSync(f.path)) {
            try {
              fs.unlinkSync(f.path);
            } catch {
              // ignore cleanup errors
            }
          }
        }
      }
    };

    const userId = Number(req.session.user_id);
    const errors = [];
    const formData = {
      ward_id: String(req.body?.ward_id || '').trim(),
      category_id: String(req.body?.category_id || '').trim(),
      title: String(req.body?.title || '').trim(),
      description: String(req.body?.description || '').trim(),
      location: String(req.body?.location || '').trim(),
      latitude: String(req.body?.latitude || '').trim(),
      longitude: String(req.body?.longitude || '').trim(),
    };

    if (uploadErr) {
      if (uploadErr.code === 'LIMIT_FILE_SIZE') {
        errors.push('Each photograph must be smaller than 5 MB.');
      } else if (uploadErr.code === 'LIMIT_UNEXPECTED_FILE' || uploadErr.code === 'LIMIT_FILE_COUNT') {
        errors.push('You can upload a maximum of 3 photographs.');
      } else {
        errors.push(uploadErr.message || 'One of the photographs could not be uploaded. Please try again.');
      }
    }

    if (!verifyCsrfToken(req, req.body?.csrf_token)) {
      errors.push('Your session verification failed. Please refresh the page and try again.');
    }

    const wardId = parsePositiveInt(formData.ward_id);
    const categoryId = parsePositiveInt(formData.category_id);
    let latitude = null;
    let longitude = null;

    if (!wardId) errors.push('Please select a valid ward.');
    if (!categoryId) errors.push('Please select a complaint category.');
    if (formData.title.length < 5 || formData.title.length > 150) {
      errors.push('The complaint title must be between 5 and 150 characters.');
    }
    if (formData.description.length < 20 || formData.description.length > 5000) {
      errors.push('The description must be between 20 and 5000 characters.');
    }
    if (!formData.location || formData.location.length > 255) {
      errors.push('Please enter the complaint location or a nearby landmark (maximum 255 characters).');
    }

    if (formData.latitude !== '' || formData.longitude !== '') {
      const latNum = Number(formData.latitude);
      const lngNum = Number(formData.longitude);
      if (
        formData.latitude === '' ||
        formData.longitude === '' ||
        !Number.isFinite(latNum) ||
        !Number.isFinite(lngNum)
      ) {
        errors.push('Please select a valid location on the map.');
      } else if (latNum < -90 || latNum > 90 || lngNum < -180 || lngNum > 180) {
        errors.push('The selected map coordinates are invalid.');
      } else {
        latitude = String(latNum);
        longitude = String(lngNum);
      }
    }

    if (wardId) {
      const wardObj = getWardById(wardId);
      if (!wardObj || wardObj.is_active !== 1) {
        errors.push('The selected ward is unavailable.');
      }
    }

    if (categoryId) {
      const catObj = getCategoryById(categoryId);
      if (!catObj || catObj.is_active !== 1) {
        errors.push('The selected complaint category is unavailable.');
      }
    }

    if (errors.length > 0) {
      cleanupUploaded();
      return res.render('citizen/submit-complaint', {
        pageTitle: 'Submit a Complaint',
        activePage: 'submit-complaint',
        errors,
        formData,
        wards: getActiveWards(),
        categories: getActiveCategories(),
      });
    }

    const complaintId = getNextId('complaints');
    const datePart = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    let complaintNumber = '';
    for (let attempt = 0; attempt < 10; attempt++) {
      const candidate = `NS-${datePart}-${crypto.randomBytes(4).toString('hex').toUpperCase()}`;
      if (!complaints.some((c) => c.complaint_number === candidate)) {
        complaintNumber = candidate;
        break;
      }
    }

    const now = new Date().toISOString();
    let firstImagePath = null;
    const savedImages = [];

    if (Array.isArray(req.files)) {
      for (const file of req.files) {
        const ext = allowedMimeToExt[file.mimetype] || 'jpg';
        const finalName = `complaint_${complaintId}_${crypto.randomBytes(12).toString('hex')}.${ext}`;
        const finalPath = path.join(uploadsDir, finalName);
        fs.renameSync(file.path, finalPath);
        const relPath = `uploads/complaints/${finalName}`;
        savedImages.push(relPath);
        if (firstImagePath === null) firstImagePath = relPath;

        complaintImages.push({
          id: getNextId('complaintImages'),
          complaint_id: complaintId,
          image_path: relPath,
          created_at: now,
        });
      }
    }

    complaints.push({
      id: complaintId,
      complaint_number: complaintNumber,
      citizen_id: userId,
      ward_id: wardId,
      category_id: categoryId,
      title: formData.title,
      description: formData.description,
      location: formData.location,
      image_path: firstImagePath,
      latitude,
      longitude,
      priority: 'medium',
      status: 'submitted',
      created_at: now,
      updated_at: now,
    });

    complaintUpdates.push({
      id: getNextId('complaintUpdates'),
      complaint_id: complaintId,
      updated_by: userId,
      old_status: null,
      new_status: 'submitted',
      update_message: 'Complaint submitted by citizen.',
      image_path: null,
      created_at: now,
    });

    logAudit(
      req,
      'complaint_submitted',
      'complaint',
      complaintId,
      `Citizen submitted complaint ${complaintNumber}.`
    );

    return res.redirect('/citizen/my-complaints.php?submitted=1');
  });
});

// My Complaints
router.get('/my-complaints.php', requireRole('citizen'), (req, res) => {
  const userId = Number(req.session.user_id);
  const mine = complaints.filter((c) => c.citizen_id === userId);

  const stats = {
    total: mine.length,
    pending: mine.filter((c) =>
      ['submitted', 'under_review', 'assigned', 'in_progress'].includes(c.status)
    ).length,
    resolved: mine.filter((c) => c.status === 'resolved').length,
    closed: mine.filter((c) => c.status === 'closed').length,
  };

  const rows = mine
    .slice()
    .sort((a, b) => {
      const t = new Date(b.created_at) - new Date(a.created_at);
      return t !== 0 ? t : b.id - a.id;
    })
    .map((c) => {
      const latestCa = getLatestAssignment(c.id);
      const dept = latestCa ? getDepartmentById(latestCa.department_id) : null;
      return {
        ...c,
        category_name: getCategoryById(c.category_id)?.category_name || 'Uncategorized',
        department_name: dept?.department_name || 'Not assigned',
      };
    });

  res.render('citizen/my-complaints', {
    pageTitle: 'My Complaints',
    activePage: 'my-complaints',
    stats,
    complaints: rows,
    submitted: req.query.submitted === '1',
  });
});

function buildCitizenComplaintDetails(complaintId, userId) {
  const c = complaints.find((item) => item.id === complaintId && item.citizen_id === userId);
  if (!c) return null;

  const ward = getWardById(c.ward_id);
  const category = getCategoryById(c.category_id);

  const imgs = complaintImages
    .filter((img) => img.complaint_id === complaintId && isSafeComplaintImage(img.image_path))
    .sort((a, b) => a.id - b.id)
    .map((img) => img.image_path);

  if (imgs.length === 0 && isSafeComplaintImage(c.image_path)) {
    imgs.push(c.image_path);
  }

  const mapInfo = buildGoogleMapsUrl(c.latitude, c.longitude, null);
  const latestCa = getLatestAssignment(complaintId);
  const assignment = latestCa
    ? {
        department_name: getDepartmentById(latestCa.department_id)?.department_name || 'Not available',
        assigned_staff: latestCa.assigned_to
          ? getUserById(latestCa.assigned_to)?.full_name || 'Not yet assigned'
          : 'Not yet assigned',
        assignment_note: latestCa.assignment_note,
        assigned_at: latestCa.assigned_at,
      }
    : null;

  const history = complaintUpdates
    .filter((u) => u.complaint_id === complaintId)
    .sort((a, b) => {
      const t = new Date(b.created_at) - new Date(a.created_at);
      return t !== 0 ? t : b.id - a.id;
    })
    .map((u) => ({
      ...u,
      updated_by: getUserById(u.updated_by)?.full_name || 'Municipal staff',
    }));

  const existingFeedback =
    feedback.find((f) => f.complaint_id === complaintId && f.citizen_id === userId) || null;

  return {
    complaint: {
      ...c,
      category_name: category?.category_name || 'Not available',
      ward_number: ward?.ward_number ?? null,
      ward_name: ward?.ward_name || '',
    },
    complaintImages: imgs,
    hasMapLocation: mapInfo.hasCoordinates,
    googleMapsUrl: mapInfo.url,
    assignment,
    history,
    existingFeedback,
    canSubmitFeedback: ['resolved', 'closed'].includes(c.status),
  };
}

// Complaint Details GET
router.get('/complaint-details.php', requireRole('citizen'), (req, res) => {
  const userId = Number(req.session.user_id);
  const complaintId = parsePositiveInt(req.query.id);
  if (!complaintId) {
    return res.redirect('/citizen/my-complaints.php');
  }

  const data = buildCitizenComplaintDetails(complaintId, userId);
  if (!data) {
    return res.status(404).send('Complaint not found or you do not have permission to view it.');
  }

  res.render('citizen/complaint-details', {
    pageTitle: 'Complaint Details',
    activePage: 'my-complaints',
    ...data,
    errors: [],
    rating: '',
    comment: '',
    feedbackSuccess: req.query.feedback === 'success',
  });
});

// Complaint Details POST (feedback)
router.post('/complaint-details.php', requireRole('citizen'), (req, res) => {
  const userId = Number(req.session.user_id);
  const complaintId = parsePositiveInt(req.query.id);
  if (!complaintId) {
    return res.redirect('/citizen/my-complaints.php');
  }

  const data = buildCitizenComplaintDetails(complaintId, userId);
  if (!data) {
    return res.status(404).send('Complaint not found or you do not have permission to view it.');
  }

  const errors = [];
  const ratingStr = String(req.body?.rating || '').trim();
  const comment = String(req.body?.comment || '').trim();
  const rating = /^\d+$/.test(ratingStr) ? Number(ratingStr) : '';

  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    errors.push('Your session has expired. Please refresh the page and try again.');
  }
  if (!data.canSubmitFeedback) {
    errors.push('Feedback is available after your complaint has been resolved.');
  }
  if (data.existingFeedback) {
    errors.push('You have already submitted feedback for this complaint.');
  }
  if (typeof rating !== 'number' || rating < 1 || rating > 5) {
    errors.push('Please select a rating between 1 and 5.');
  }
  if (comment.length > 1000) {
    errors.push('Feedback must not exceed 1000 characters.');
  }

  if (errors.length === 0) {
    feedback.push({
      id: getNextId('feedback'),
      complaint_id: complaintId,
      citizen_id: userId,
      rating,
      comment,
      created_at: new Date().toISOString(),
    });
    logAudit(req, 'feedback_submitted', 'complaint', complaintId, 'Citizen submitted complaint feedback.');
    return res.redirect(`/citizen/complaint-details.php?id=${complaintId}&feedback=success`);
  }

  return res.render('citizen/complaint-details', {
    pageTitle: 'Complaint Details',
    activePage: 'my-complaints',
    ...data,
    errors,
    rating,
    comment,
    feedbackSuccess: false,
  });
});

// Citizen Notifications GET
router.get('/notifications.php', requireRole('citizen'), (req, res) => {
  const userId = Number(req.session.user_id);
  const all = notifications
    .filter((n) => n.user_id === userId)
    .sort((a, b) => {
      const t = new Date(b.created_at) - new Date(a.created_at);
      return t !== 0 ? t : b.id - a.id;
    });

  const totalNotifications = all.length;
  const unreadCount = all.filter((n) => n.is_read === 0).length;
  const perPage = 10;
  const totalPages = Math.max(1, Math.ceil(totalNotifications / perPage));
  let currentPage = parsePositiveInt(req.query.page) || 1;
  currentPage = Math.min(currentPage, totalPages);
  const offset = (currentPage - 1) * perPage;
  const items = all.slice(offset, offset + perPage);

  const success =
    req.query.marked === 'all'
      ? 'All notifications have been marked as read.'
      : req.query.marked === '1'
      ? 'Notification marked as read.'
      : '';

  res.render('citizen/notifications', {
    pageTitle: 'Notifications',
    activePage: 'notifications',
    error: '',
    success,
    totalNotifications,
    unreadCount,
    totalPages,
    currentPage,
    startRecord: totalNotifications > 0 ? offset + 1 : 0,
    endRecord: Math.min(offset + perPage, totalNotifications),
    notifications: items,
  });
});

// Citizen Notifications POST
router.post('/notifications.php', requireRole('citizen'), (req, res) => {
  const userId = Number(req.session.user_id);
  if (!verifyCsrfToken(req, req.body?.csrf_token)) {
    const all = notifications.filter((n) => n.user_id === userId);
    return res.render('citizen/notifications', {
      pageTitle: 'Notifications',
      activePage: 'notifications',
      error: 'Your request could not be verified. Please refresh the page and try again.',
      success: '',
      totalNotifications: all.length,
      unreadCount: all.filter((n) => n.is_read === 0).length,
      totalPages: Math.max(1, Math.ceil(all.length / 10)),
      currentPage: 1,
      startRecord: all.length > 0 ? 1 : 0,
      endRecord: Math.min(10, all.length),
      notifications: all.slice(0, 10),
    });
  }

  if (req.body?.mark_all) {
    for (const n of notifications) {
      if (n.user_id === userId && n.is_read === 0) n.is_read = 1;
    }
    return res.redirect('/citizen/notifications.php?marked=all');
  }

  const notificationId = parsePositiveInt(req.body?.notification_id);
  if (!notificationId) {
    return res.redirect('/citizen/notifications.php');
  }

  const target = notifications.find((n) => n.id === notificationId && n.user_id === userId);
  if (target) target.is_read = 1;
  return res.redirect('/citizen/notifications.php?marked=1');
});

export default router;
