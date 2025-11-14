const express = require('express');
const bodyParser = require('body-parser');
const path = require('path');
const db = require('./database');

const app = express();
const PORT = process.env.PORT || 5000;

app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

app.use(bodyParser.urlencoded({ extended: true }));
app.use(bodyParser.json());
app.use('/assets', express.static(path.join(__dirname, 'assets')));

function formatDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  const day = String(d.getDate()).padStart(2, '0');
  const month = String(d.getMonth() + 1).padStart(2, '0');
  const year = d.getFullYear();
  return `${day}/${month}/${year}`;
}

function formatMonth(monthStr) {
  if (!monthStr) return '';
  const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                      'July', 'August', 'September', 'October', 'November', 'December'];
  const parts = monthStr.split('-');
  if (parts.length === 2) {
    const monthIndex = parseInt(parts[1], 10) - 1;
    return `${monthNames[monthIndex]} ${parts[0]}`;
  }
  return monthStr;
}

function normalizeAndValidateDate(rawDate) {
  if (!rawDate) return null;
  const trimmed = rawDate.trim();
  
  if (/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) {
    const d = new Date(trimmed + 'T00:00:00');
    if (isNaN(d.getTime())) return null;
    const normalized = d.toISOString().split('T')[0];
    if (normalized !== trimmed) return null;
    return trimmed;
  }
  
  if (/^\d{2}\/\d{2}\/\d{4}$/.test(trimmed)) {
    const parts = trimmed.split('/');
    const day = parseInt(parts[0], 10);
    const month = parseInt(parts[1], 10);
    const year = parseInt(parts[2], 10);
    const isoDate = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    const d = new Date(isoDate + 'T00:00:00');
    if (isNaN(d.getTime())) return null;
    if (d.getDate() !== day || d.getMonth() + 1 !== month || d.getFullYear() !== year) {
      return null;
    }
    return isoDate;
  }
  
  const d = new Date(trimmed);
  if (isNaN(d.getTime())) return null;
  return d.toISOString().split('T')[0];
}

app.post('/api/sales/add', (req, res) => {
  const { sale_date, item, amount, profit } = req.body;
  if (!item || !amount || parseFloat(amount) <= 0) {
    return res.redirect('/?error=' + encodeURIComponent('กรุณากรอกชื่อสินค้าและยอดที่ถูกต้อง'));
  }
  const stmt = db.prepare('INSERT INTO sales (sale_date, item, amount, profit, created_at) VALUES (?, ?, ?, ?, ?)');
  stmt.run(sale_date || new Date().toISOString().split('T')[0], item, parseFloat(amount), parseFloat(profit || 0), new Date().toISOString());
  res.redirect('/');
});

app.post('/api/sales/update', (req, res) => {
  const { id, sale_date, item, amount, profit } = req.body;
  if (!item || !amount || parseFloat(amount) <= 0) {
    return res.redirect('/?error=' + encodeURIComponent('กรุณากรอกชื่อสินค้าและยอดที่ถูกต้อง'));
  }
  const stmt = db.prepare('UPDATE sales SET sale_date = ?, item = ?, amount = ?, profit = ? WHERE id = ?');
  stmt.run(sale_date, item, parseFloat(amount), parseFloat(profit || 0), parseInt(id));
  res.redirect('/');
});

app.post('/api/sales/delete', (req, res) => {
  const { id } = req.body;
  const stmt = db.prepare('DELETE FROM sales WHERE id = ?');
  stmt.run(parseInt(id));
  res.redirect('/');
});

app.get('/', (req, res) => {
  const page = req.query.page || 'home';
  const error = req.query.error || null;

  const sales = db.prepare('SELECT * FROM sales ORDER BY id DESC LIMIT 100').all();

  const daily = db.prepare(`
    SELECT sale_date, SUM(amount) as total_sales, SUM(profit) as total_profit 
    FROM sales 
    GROUP BY sale_date 
    ORDER BY sale_date DESC 
    LIMIT 30
  `).all();

  let dailyOverview = null;
  if (req.query.overview === '1' && page === 'day') {
    dailyOverview = db.prepare(`
      SELECT sale_date, SUM(amount) as total_sales, SUM(profit) as total_profit 
      FROM sales 
      GROUP BY sale_date 
      ORDER BY sale_date ASC
    `).all();
  }

  const monthly = db.prepare(`
    SELECT substr(sale_date, 1, 7) as month, SUM(amount) as total_sales, SUM(profit) as total_profit 
    FROM sales 
    GROUP BY month 
    ORDER BY month DESC 
    LIMIT 24
  `).all();

  let detailSales = null;
  let detailTitle = null;

  if (page === 'day' && req.query.date) {
    const selectedDateIso = normalizeAndValidateDate(req.query.date);

    if (selectedDateIso) {
      detailSales = db.prepare('SELECT * FROM sales WHERE sale_date = ? ORDER BY id DESC').all(selectedDateIso);
      if (detailSales.length > 0) {
        detailTitle = 'รายละเอียดวันที่ ' + selectedDateIso;
      } else {
        detailSales = null;
      }
    }
  } else if (page === 'month' && req.query.month) {
    const selectedMonth = req.query.month;
    detailSales = db.prepare("SELECT * FROM sales WHERE substr(sale_date, 1, 7) = ? ORDER BY sale_date DESC").all(selectedMonth);
    if (detailSales.length > 0) {
      detailTitle = 'รายละเอียดเดือน ' + selectedMonth;
    } else {
      detailSales = null;
    }
  }

  let editSale = null;
  if (page === 'edit' && req.query.id) {
    editSale = db.prepare('SELECT * FROM sales WHERE id = ? LIMIT 1').get(parseInt(req.query.id));
    if (!editSale) {
      return res.redirect('/');
    }
  }

  const dailyList = dailyOverview || daily;
  const filterDate = (page === 'day' && req.query.date) ? req.query.date : null;
  const filterMonth = (page === 'month' && req.query.month) ? req.query.month : null;

  res.render('index', {
    page,
    error,
    sales,
    daily: dailyList,
    monthly,
    detailSales,
    detailTitle,
    editSale,
    filterDate,
    filterMonth,
    query: req.query,
    formatDate,
    formatMonth,
    currentDate: new Date().toISOString().split('T')[0],
    currentMonth: new Date().toISOString().substring(0, 7)
  });
});

app.listen(PORT, '0.0.0.0', () => {
  console.log(`Server running on http://0.0.0.0:${PORT}`);
});
