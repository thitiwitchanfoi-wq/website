# ระบบบันทึกการขาย (PHP + SQLite + Bootstrap)

คำอธิบาย: เว็บไซต์บันทึกการขาย พร้อมสรุปยอดต่อวันและต่อเดือน เขียนด้วย PHP, ใช้ SQLite เป็นฐานข้อมูล และตกแต่งด้วย Bootstrap (ธีมสีเขียว/ขาว/ดำ) มี dark mode

เรียกใช้งานแบบง่าย (ต้องมี PHP ติดตั้งบนเครื่อง):

1. เปิด PowerShell ในโฟลเดอร์โปรเจค `c:\Users\User\Desktop\rrr`
2. สร้างฐานข้อมูลและตาราง (รันสคริปต์ migration):

```powershell
php migrations/init_db.php
```

3. รันเซิร์ฟเวอร์ PHP แบบ built-in:

```powershell
php -S localhost:8000 -t public
```

4. เปิดเบราว์เซอร์ที่ `http://localhost:8000`

หมายเหตุ: ไฟล์ฐานข้อมูลจะถูกสร้างใน `data/sales.db` เพื่อความเรียบง่ายใช้ SQLite (ไม่ต้องติดตั้ง MySQL)

ถ้าต้องการให้ผมช่วยติดตั้งบนเว็บเซิร์ฟเวอร์จริง (Apache/Nginx) หรือปรับให้เป็น MySQL แจ้งได้ครับ
