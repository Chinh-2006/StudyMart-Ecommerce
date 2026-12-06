
# SETUP GUIDE

## 1. Project Overview

StudyMart is an e-commerce website for stationery and school supplies.

## 2. Technologies

- Backend: PHP / Laravel
- Database: MySQL
- Frontend: HTML, CSS, JavaScript
- Version Control: Git and GitHub

## 3. Requirements

- PHP
- Composer
- MySQL
- Node.js and npm
- Git

## 4. Installation

### Step 1: Clone the Repository

```bash
git clone https://github.com/Chinh-2006/StudyMart-Ecommerce.git
cd StudyMart-Ecommerce
```

### Step 2: Install Dependencies

```bash
composer install
npm install
```

### Step 3: Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

### Step 4: Configure Database

Create a MySQL database named:

`studymart`

Update the database settings in the `.env` file.

### Step 5: Run Database Migrations

```bash
php artisan migrate
```

### Step 6: Start the Development Server

```bash
php artisan serve
```

### Step 7: Open the Website

Visit:

http://127.0.0.1:8000

## 5. Notes

- Make sure MySQL is running before starting the application.
- Configure the `.env` file before running the project.
- Do not upload the `.env` file to GitHub.
- Additional setup instructions will be updated when development is completed.
