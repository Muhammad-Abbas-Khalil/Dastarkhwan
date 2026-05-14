# 🍽️ Dastarkhwan — Rescue Food. Feed Lives.

> A full-stack food rescue platform connecting restaurants and wedding halls with verified NGOs to reduce food waste in Pakistan.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=flat&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=flat&logo=javascript&logoColor=black)
![XAMPP](https://img.shields.io/badge/XAMPP-Local-FB7A24?style=flat&logo=xampp&logoColor=white)

---

## 🌍 The Problem

Pakistan wastes **36 million tons of food every year** — while millions go hungry. Surplus food from restaurants, wedding halls, and events goes to landfills daily. Dastarkhwan exists to change that.

---

## ✨ Features

- **Multi-Role Authentication** — Separate dashboards for Donors, Receivers (NGOs), and Admins
- **Live Food Feed** — Real-time listings of available surplus food for NGOs to browse and claim
- **OTP Handover System** — A 4-digit OTP confirms the physical handover of food between donor and NGO
- **Proof of Delivery** — NGOs upload a photo after distributing food, closing the accountability loop
- **Live Impact Tracker** — Homepage counter showing total meals rescued, donors, and partner NGOs
- **Admin Panel** — Admins approve/reject NGO registrations before they can access the platform
- **bcrypt Password Hashing** — Secure password storage using PHP's `password_hash()`

---

## 🗂️ Project Structure

```
dastarkhwan/
│
├── assets/
│   ├── css/style.css          # Custom theme (green + orange palette)
│   ├── js/script.js           # Frontend validation & alerts
│   ├── images/
│   └── uploads/               # Proof of delivery photos
│
├── includes/
│   ├── db_connect.php         # MySQL connection
│   ├── header.php             # Navbar (role-aware)
│   └── footer.php             # Footer + Bootstrap JS
│
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── donor/
│   ├── dashboard.php          # Donor's listing history
│   ├── post_food.php          # Post a new food listing
│   └── verify_otp.php         # Enter OTP to confirm handover
│
├── receiver/
│   ├── feed.php               # Browse available food
│   ├── claim_food.php         # Claim a listing
│   └── upload_proof.php       # Upload delivery photo
│
├── admin/
│   ├── dashboard.php          # System-wide overview
│   └── verify_users.php       # Approve / reject NGOs
│
├── database/
│   └── dastarkhwan.sql        # Full database schema + seed data
│
└── index.php                  # Landing page with impact tracker
```

---

## 🗄️ Database Schema

Two core tables power the entire platform:

**`users`** — Stores Donors, Receivers (NGOs), and Admins

| Column | Type | Description |
|---|---|---|
| id | INT (PK) | Auto increment |
| name | VARCHAR | Restaurant or NGO name |
| email | VARCHAR (Unique) | Login email |
| password | VARCHAR | bcrypt hash |
| role | ENUM | `donor`, `receiver`, `admin` |
| phone | VARCHAR | Contact number |
| is_verified | TINYINT | `0` = Pending, `1` = Approved |

**`food_listings`** — Every food donation from post to delivery

| Column | Type | Description |
|---|---|---|
| id | INT (PK) | Auto increment |
| donor_id | INT (FK) | References `users.id` |
| title | VARCHAR | e.g. "20kg Biryani" |
| quantity | INT | Servings or kg |
| location | VARCHAR | Pickup address |
| expiry_time | DATETIME | When food goes bad |
| status | ENUM | `available` to `claimed` to `picked_up` to `delivered` |
| claimed_by | INT (FK) | NGO's `users.id` |
| otp_code | INT | 4-digit handover code |
| proof_image | VARCHAR | File path of delivery photo |

---

## 🔄 How It Works

```
Donor posts food
      ↓
NGO browses feed → Claims listing
      ↓
System generates OTP
      ↓
NGO drives to Donor → Donor enters OTP → Status: picked_up
      ↓
NGO distributes food → Uploads photo → Status: delivered
      ↓
Impact Tracker updates
```

---

## 🚀 Getting Started (Local Setup)

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP)

### Installation

1. **Clone the repo** into your XAMPP `htdocs` folder:
   ```bash
   git clone https://github.com/Muhammad-Abbas-Khalil/Dastarkhwan.git
   ```

2. **Start XAMPP** — make sure Apache and MySQL are running

3. **Set up the database:**
   - Go to `http://localhost/phpmyadmin`
   - Click the **SQL** tab
   - Paste and run the contents of `database/dastarkhwan.sql`

4. **Open the app:**
   ```
   http://localhost/Dastarkhwan
   ```

5. **Default admin login:**
   ```
   Email:    admin@dastarkhwan.pk
   Password: admin123
   ```

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, JavaScript (ES6+), Bootstrap 5 |
| Backend | PHP 8.x |
| Database | MySQL (via phpMyAdmin) |
| Local Server | XAMPP (Apache) |
| Fonts | Google Fonts — Playfair Display, DM Sans |
| Icons | Bootstrap Icons |

---

## 👤 Roles & Access

| Role | Access |
|---|---|
| **Donor** | Post food listings, verify OTP handover, view donation history |
| **Receiver (NGO)** | Browse available food, claim listings, upload proof of delivery |
| **Admin** | Approve/reject NGO registrations, view system dashboard |

> NGOs must be approved by an Admin before they can claim food listings.

---

## 🎓 Academic Context

This project was built as a **Web Engineering course project** at [IMSciences, Peshawar](https://www.imsciences.edu.pk/). It demonstrates a complete CRUD application with session-based authentication, relational database design, file uploads, and role-based access control.

---

## 👨‍💻 Author

**Muhammad Abbas Khalil**
BS Computer Science — IMSciences, Peshawar (3rd Year)

[![GitHub](https://img.shields.io/badge/GitHub-Muhammad--Abbas--Khalil-181717?style=flat&logo=github)](https://github.com/Muhammad-Abbas-Khalil)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-Connect-0A66C2?style=flat&logo=linkedin)](https://www.linkedin.com/in/muhammad-abbas-khalil-586711297/)
