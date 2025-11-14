# ระบบบันทึกการขาย (Node.js + SQLite + Bootstrap)

## คำอธิบาย
เว็บไซต์บันทึกการขาย พร้อมสรุปยอดต่อวันและต่อเดือน เขียนด้วย **Node.js, Express.js** ใช้ **SQLite** เป็นฐานข้อมูล และตกแต่งด้วย **Bootstrap** (ธีมสีเขียว/ขาว/ดำ) มี **Dark Mode**

## เทคโนโลยีที่ใช้
- **Backend**: Node.js + Express.js
- **Database**: SQLite (better-sqlite3)
- **Template Engine**: EJS
- **Frontend**: Bootstrap 5.3.2, Custom CSS
- **Font**: Kanit (Google Fonts)

## ฟีเจอร์
- ✅ เพิ่ม/แก้ไข/ลบรายการขาย
- ✅ บันทึกวันที่, สินค้า, ยอดขาย, กำไร
- ✅ สรุปยอดขายต่อวัน (30 วันล่าสุด)
- ✅ สรุปยอดขายต่อเดือน (24 เดือนล่าสุด)
- ✅ ดูรายละเอียดการขายแต่ละวัน/เดือน
- ✅ Dark Mode (บันทึกใน localStorage)
- ✅ Responsive Design (รองรับมือถือ)

## วิธีติดตั้งและรัน

### 1. ติดตั้ง Dependencies
```bash
npm install
```

### 2. รันเซิร์ฟเวอร์
```bash
npm start
```

### 3. เปิดเบราว์เซอร์
ไปที่ `http://localhost:5000`

## โครงสร้างโปรเจกต์
```
.
├── server.js           # Express server หลัก
├── database.js         # การจัดการ SQLite database
├── package.json        # Node.js dependencies
├── views/
│   └── index.ejs      # EJS template
├── assets/
│   ├── css/
│   │   └── custom.css # Custom styles + Dark mode
│   └── js/
│       └── app.js     # JavaScript สำหรับ Dark mode และ Modal
└── data/
    └── sales.db       # SQLite database (สร้างอัตโนมัติ)
```

## API Endpoints
- `GET /` - หน้าหลัก
- `POST /api/sales/add` - เพิ่มรายการขาย
- `POST /api/sales/update` - แก้ไขรายการขาย
- `POST /api/sales/delete` - ลบรายการขาย

## หมายเหตุ
- ฐานข้อมูล SQLite จะถูกสร้างอัตโนมัติในโฟลเดอร์ `data/sales.db`
- Dark Mode จะบันทึกค่าใน localStorage ของเบราว์เซอร์
- ระบบรองรับการแสดงผลบนมือถือ (Responsive)

## การ Deploy บน Replit
1. โปรเจกต์จะรันอัตโนมัติบน port 5000
2. ไม่ต้องตั้งค่าเพิ่มเติม
3. Database จะถูกสร้างอัตโนมัติ

## License
ISC
# suss
# suss
