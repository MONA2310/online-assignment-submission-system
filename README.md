# 📚 Online Assignment Submission System

A web-based platform that allows **students and faculty** to manage assignments efficiently — similar to Google Classroom.

---

## 🚀 Features

### 👨‍🏫 Faculty
- Create subjects/courses
- Create assignments with due date & marks
- View student submissions
- Grade assignments
- Add feedback

### 👨‍🎓 Students
- View enrolled subjects
- View assignments
- Submit assignments (file upload)
- Track submission status & grades

### 🌟 General
- Secure login & registration system
- Role-based access (Student / Faculty)
- Responsive UI (mobile-friendly)
- Light / Dark theme toggle
- Clean dashboard (Google Classroom style)

---

## 🛠️ Tech Stack

- **Frontend:** HTML, CSS, JavaScript  
- **Backend:** PHP  
- **Database:** MySQL  
- **Server:** XAMPP (Apache)

---

## 🗂️ Database Structure

### Users Table
- id, name, email, password, role

### Assignments Table
- id, title, description, faculty_id, subject_id, due_date

### Submissions Table
- id, assignment_id, student_id, file, grade, feedback, submitted_at

### Subjects Table
- id, name, code, color, faculty_id

---

## ⚙️ Installation & Setup

1. Install **XAMPP**
2. Clone this repository:
   ```bash
   git clone https://github.com/MONA2310/online-assignment-submission-system.git


## Demo video
https://youtu.be/oaZmi6CR1GI

