const express = require('express');
const session = require('express-session');
const multer = require('multer');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const app = express();
const PORT = process.env.PORT || 3000;
const ROOT = __dirname;
const IS_PRODUCTION = process.env.NODE_ENV === 'production';
const PERSIST_ROOT = process.env.PERSIST_ROOT || ROOT;
const DATA_DIR = process.env.DATA_DIR || path.join(PERSIST_ROOT, 'data');
const UPLOADS_DIR = process.env.UPLOADS_DIR || path.join(PERSIST_ROOT, 'uploads');
const DATA_FILE = path.join(DATA_DIR, 'site.json');
const SEED_DATA_DIR = path.join(ROOT, 'data');
const SEED_UPLOADS_DIR = path.join(ROOT, 'uploads');
const LEGACY_ADMIN_USERNAME = process.env.ADMIN_USERNAME || '';
const LEGACY_ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || '';
const OWNER_ADMIN_USERNAME = process.env.OWNER_ADMIN_USERNAME || 'admin';
const OWNER_ADMIN_SALT = process.env.OWNER_ADMIN_SALT || '9398a036d157943c2130a13820cb59f0';
const OWNER_ADMIN_HASH = process.env.OWNER_ADMIN_HASH || 'ebb2894850dc65a3e33af067ec8a622ced53dd10e516a7c7053e3b33d323d665e0ca2919d8955fdadd6a5b05b9dc41446026f31f21b27e02823da542c2a40f5b';
const SESSION_SECRET = process.env.SESSION_SECRET || 'local-dev-secret-change-before-production';

if (IS_PRODUCTION && SESSION_SECRET === 'local-dev-secret-change-before-production') {
  throw new Error('SESSION_SECRET must be set in production.');
}

fs.mkdirSync(DATA_DIR, { recursive: true });
fs.mkdirSync(UPLOADS_DIR, { recursive: true });

function dirHasFiles(dir) {
  try { return fs.readdirSync(dir).length > 0; } catch { return false; }
}
function bootstrapPersistentStorage() {
  const dataDifferent = path.resolve(DATA_DIR) !== path.resolve(SEED_DATA_DIR);
  const uploadsDifferent = path.resolve(UPLOADS_DIR) !== path.resolve(SEED_UPLOADS_DIR);
  if (dataDifferent && !fs.existsSync(DATA_FILE)) {
    const seedFile = path.join(SEED_DATA_DIR, 'site.json');
    if (fs.existsSync(seedFile)) fs.copyFileSync(seedFile, DATA_FILE);
  }
  if (uploadsDifferent && !dirHasFiles(UPLOADS_DIR) && fs.existsSync(SEED_UPLOADS_DIR)) {
    fs.cpSync(SEED_UPLOADS_DIR, UPLOADS_DIR, { recursive: true, force: false });
  }
}
bootstrapPersistentStorage();

function defaultData() {
  return {
    settings: {
      brandName: 'نسق الهوية', primary: '#251867', accent: '#f6741f', heroEyebrow: 'هوية بصرية · طباعة · تغليف · إعلان',
      heroTitle1: 'نصنع حضورًا', heroTitle2: 'يُرى ويُتذكّر.',
      heroSubtitle: 'من الفكرة إلى التنفيذ، نصنع حلولًا بصرية تجمع بين الإبداع والدقة وتمنح علامتك حضورًا يليق بها.',
      aboutTitle: 'حيث تلتقي الفكرة بالهوية.',
      aboutText: 'نحن فريق متخصص في بناء التجارب البصرية؛ من الهوية والتصميم إلى الطباعة والتغليف والتنفيذ الإعلاني، بمنهج يهتم بالتفاصيل قبل أي شيء.',
      whatsapp: '', instagram: 'https://www.instagram.com/identity.layout', email: '', phone: '', address: '', logo: '/assets/logo-nasaq.png'
    },
    projects: []
  };
}

function readData() {
  try { return JSON.parse(fs.readFileSync(DATA_FILE, 'utf8')); }
  catch { const d = defaultData(); writeData(d); return d; }
}
function writeData(data) {
  const tmp = `${DATA_FILE}.tmp`;
  fs.writeFileSync(tmp, JSON.stringify(data, null, 2), 'utf8');
  fs.renameSync(tmp, DATA_FILE);
}
function safeUnlink(urlPath) {
  if (!urlPath || !urlPath.startsWith('/uploads/')) return;
  const fp = path.join(UPLOADS_DIR, path.basename(urlPath));
  fs.unlink(fp, () => {});
}

app.disable('x-powered-by');
if (IS_PRODUCTION) app.set('trust proxy', 1);
app.use((req, res, next) => {
  res.setHeader('X-Content-Type-Options', 'nosniff');
  res.setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
  res.setHeader('X-Frame-Options', 'SAMEORIGIN');
  next();
});

app.use(express.json({ limit: '2mb' }));
app.use(express.urlencoded({ extended: true }));
app.use(session({
  secret: SESSION_SECRET,
  resave: false,
  saveUninitialized: false,
  cookie: { httpOnly: true, sameSite: 'lax', secure: IS_PRODUCTION, maxAge: 1000 * 60 * 60 * 8 }
}));
app.use('/uploads', express.static(UPLOADS_DIR, { maxAge: '7d' }));
app.use(express.static(path.join(ROOT, 'public')));

const storage = multer.diskStorage({
  destination: (_, __, cb) => cb(null, UPLOADS_DIR),
  filename: (_, file, cb) => {
    const ext = path.extname(file.originalname || '').toLowerCase().replace(/[^.a-z0-9]/g, '') || '.jpg';
    cb(null, `${Date.now()}-${crypto.randomBytes(5).toString('hex')}${ext}`);
  }
});
const upload = multer({ storage, limits: { fileSize: 15 * 1024 * 1024, files: 12 }, fileFilter: (_, file, cb) => cb(null, /^image\//.test(file.mimetype)) });

const LOGIN_WINDOW_MS = 15 * 60 * 1000;
const LOGIN_MAX_ATTEMPTS = 8;
const loginAttempts = new Map();
function loginAllowed(ip) {
  const now = Date.now();
  const state = loginAttempts.get(ip);
  if (!state || now - state.startedAt > LOGIN_WINDOW_MS) {
    loginAttempts.set(ip, { startedAt: now, count: 0 });
    return true;
  }
  return state.count < LOGIN_MAX_ATTEMPTS;
}
function noteFailedLogin(ip) {
  const now = Date.now();
  const state = loginAttempts.get(ip);
  if (!state || now - state.startedAt > LOGIN_WINDOW_MS) loginAttempts.set(ip, { startedAt: now, count: 1 });
  else state.count += 1;
}
function passwordsMatch(a, b) {
  const aa = Buffer.from(String(a || ''));
  const bb = Buffer.from(String(b || ''));
  return aa.length === bb.length && crypto.timingSafeEqual(aa, bb);
}

function ownerCredentialsMatch(username, password) {
  const userMatches = passwordsMatch(String(username || '').toLowerCase(), OWNER_ADMIN_USERNAME.toLowerCase());
  if (!userMatches) return false;
  const candidate = crypto.scryptSync(String(password || ''), OWNER_ADMIN_SALT, 64);
  return passwordsMatch(candidate.toString('hex'), OWNER_ADMIN_HASH);
}

function legacyCredentialsMatch(username, password) {
  return LEGACY_ADMIN_USERNAME !== '' && LEGACY_ADMIN_PASSWORD !== ''
    && passwordsMatch(String(username || '').toLowerCase(), LEGACY_ADMIN_USERNAME.toLowerCase())
    && passwordsMatch(password, LEGACY_ADMIN_PASSWORD);
}

function requireAuth(req, res, next) {
  if (req.session && req.session.admin) return next();
  res.status(401).json({ error: 'unauthorized' });
}

app.get('/api/site', (req, res) => res.json(readData()));
app.get('/api/admin/status', (req, res) => res.json({ authenticated: !!req.session.admin }));
app.post('/api/admin/login', (req, res) => {
  const ip = req.ip || req.socket.remoteAddress || 'unknown';
  if (!loginAllowed(ip)) return res.status(429).json({ error: 'too-many-attempts' });
  if (!ownerCredentialsMatch(req.body.username, req.body.password) && !legacyCredentialsMatch(req.body.username, req.body.password)) {
    noteFailedLogin(ip);
    return res.status(401).json({ error: 'wrong-credentials' });
  }
  loginAttempts.delete(ip);
  req.session.admin = true;
  req.session.username = String(req.body.username || '');
  res.json({ ok: true });
});
app.post('/api/admin/logout', requireAuth, (req, res) => req.session.destroy(() => res.json({ ok: true })));

app.post('/api/admin/settings', requireAuth, upload.single('logo'), (req, res) => {
  const data = readData();
  const s = data.settings || {};
  const fields = ['brandName','primary','accent','heroEyebrow','heroTitle1','heroTitle2','heroSubtitle','aboutTitle','aboutText','whatsapp','instagram','email','phone','address'];
  fields.forEach(k => { if (req.body[k] !== undefined) s[k] = String(req.body[k]).trim(); });
  if (req.body.removeLogo === 'true' || req.body.removeLogo === 'on') { safeUnlink(s.logo); s.logo = ''; }
  if (req.file) { safeUnlink(s.logo); s.logo = `/uploads/${req.file.filename}`; }
  data.settings = s; writeData(data); res.json({ ok: true, settings: s });
});

app.post('/api/admin/projects', requireAuth, upload.fields([{ name: 'cover', maxCount: 1 }, { name: 'gallery', maxCount: 10 }]), (req, res) => {
  const data = readData();
  const cover = req.files?.cover?.[0];
  if (!cover) return res.status(400).json({ error: 'cover-required' });
  const gallery = (req.files?.gallery || []).map(f => `/uploads/${f.filename}`);
  const project = {
    id: crypto.randomUUID(),
    title: String(req.body.title || '').trim(),
    category: String(req.body.category || '').trim(),
    titleEn: String(req.body.titleEn || '').trim(),
    categoryEn: String(req.body.categoryEn || '').trim(),
    year: String(req.body.year || '').trim(),
    order: Number(req.body.order || 0),
    description: String(req.body.description || '').trim(),
    descriptionEn: String(req.body.descriptionEn || '').trim(),
    featured: req.body.featured === 'on' || req.body.featured === 'true',
    cover: `/uploads/${cover.filename}`,
    gallery,
    createdAt: Date.now()
  };
  if (!project.title || !project.category) return res.status(400).json({ error: 'missing-fields' });
  data.projects.push(project); writeData(data); res.json({ ok: true, project });
});

app.put('/api/admin/projects/:id', requireAuth, upload.fields([{ name: 'cover', maxCount: 1 }, { name: 'gallery', maxCount: 10 }]), (req, res) => {
  const data = readData();
  const p = data.projects.find(x => x.id === req.params.id);
  if (!p) return res.status(404).json({ error: 'not-found' });
  ['title','category','titleEn','categoryEn','year','description','descriptionEn'].forEach(k => { if (req.body[k] !== undefined) p[k] = String(req.body[k]).trim(); });
  if (req.body.order !== undefined) p.order = Number(req.body.order || 0);
  p.featured = req.body.featured === 'on' || req.body.featured === 'true';
  const newCover = req.files?.cover?.[0];
  if (newCover) { safeUnlink(p.cover); p.cover = `/uploads/${newCover.filename}`; }
  const newGallery = (req.files?.gallery || []).map(f => `/uploads/${f.filename}`);
  if (newGallery.length) {
    const replace = req.body.replaceGallery === 'on' || req.body.replaceGallery === 'true';
    if (replace) { (p.gallery || []).forEach(safeUnlink); p.gallery = newGallery; }
    else p.gallery = [...(p.gallery || []), ...newGallery];
  }
  writeData(data); res.json({ ok: true, project: p });
});

app.delete('/api/admin/projects/:id', requireAuth, (req, res) => {
  const data = readData();
  const idx = data.projects.findIndex(x => x.id === req.params.id);
  if (idx < 0) return res.status(404).json({ error: 'not-found' });
  const [p] = data.projects.splice(idx, 1);
  safeUnlink(p.cover); (p.gallery || []).forEach(safeUnlink);
  writeData(data); res.json({ ok: true });
});

app.get('/healthz', (_, res) => res.status(200).json({ ok: true }));
app.get('/admin', (_, res) => res.sendFile(path.join(ROOT, 'public', 'admin.html')));
app.use((req, res) => res.sendFile(path.join(ROOT, 'public', 'index.html')));

app.listen(PORT, '0.0.0.0', () => {
  console.log(`Identity Showcase running on port ${PORT}`);
  console.log(`Storage: data=${DATA_DIR} uploads=${UPLOADS_DIR}`);
});
