# Sales Recording System

## Overview
ระบบบันทึกการขายแบบเต็มรูปแบบ พัฒนาด้วย Node.js, Express.js, SQLite และ Bootstrap พร้อม Dark Mode

## Project Structure
- **Backend**: Node.js + Express.js
- **Database**: SQLite (better-sqlite3)
- **Template Engine**: EJS
- **Frontend**: Bootstrap 5.3.2 + Custom CSS/JS
- **Server Port**: 5000

## Recent Changes
- **2025-11-14**: เปลี่ยนทั้งโปรเจกต์จาก PHP เป็น Node.js
  - แปลง PHP server เป็น Express.js
  - แปลง PDO database เป็น better-sqlite3
  - แปลง PHP templates เป็น EJS
  - ย้าย static assets (CSS, JS) มาใช้กับ Express
  - ลบไฟล์ PHP ทั้งหมด (public/, src/, migrations/)
  - อัปเดต workflow ใช้ `npm start` แทน `python -m http.server`
  - ระบบทำงานได้เต็มรูปแบบเหมือนเดิม

## Features
- เพิ่ม/แก้ไข/ลบรายการขาย
- สรุปยอดต่อวัน และต่อเดือน
- คำนวณกำไรและทุน
- Dark Mode with localStorage
- Responsive design

## Technical Details
- Database จะถูกสร้างอัตโนมัติใน `data/sales.db`
- Server รันบน port 5000 (bind to 0.0.0.0)
- ใช้ EJS สำหรับ server-side rendering
- Bootstrap Modals สำหรับแก้ไขและลบข้อมูล
