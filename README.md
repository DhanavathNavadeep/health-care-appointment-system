# Healthcare Appointment Management System

Welcome to the **Healthcare Appointment Management System** (CarePlus). This is a comprehensive, production-ready healthcare management application built with PHP, MySQL, Bootstrap 5, jQuery, AJAX, Twilio API, and PHPMailer.

---

## 🚀 VS Code Workspace Features (Pre-Configured)

This project has been fully configured as a native VS Code Workspace. Inside the `.vscode/` directory and the `.code-workspace` file, you will find:

1. **Extensions Recommendations** (`.vscode/extensions.json`):
   - **PHP Intelephense**: For smart code completion, auto-import, formatting, and syntax highlighting.
   - **PHP Debug**: Enable interactive step-by-step debugging using Xdebug.
   - **HTML CSS Support**, **Auto Close Tag**, and **Auto Rename Tag**: Enhances editing of responsive Bootstrap components.

2. **Automated Tasks** (`.vscode/tasks.json`):
   - **Start PHP Dev Server**: Instantly launches the PHP built-in web server at `http://localhost:8000`. You don't need to manually configure Apache in XAMPP to view/preview the app!
   - **Run Reminders Scheduler**: Runs the cron-like reminder script to scan for tomorrow's appointments and log SMS/email alerts.
   - **Composer Install**: Easily download/install dependency libraries with vendor checkout parameters.
   - **Lint project PHP files**: A recursive linter task that scans all project files for syntax errors.

3. **PHP Debugger Configurations** (`.vscode/launch.json`):
   - **Listen for Xdebug**: Hooks into Xdebug on port 9003 for live step-debugging.
   - **Launch Built-in Server & Debug**: Boots up the dev server and immediately opens the application in your default browser.
   - **Launch Current Script**: Runs the currently active file in the editor via the CLI.

4. **Workspace Preferences** (`.vscode/settings.json`):
   - Configures the linting executable (`C:\xampp\php\php.exe`).
   - Ensures CSS, HTML, and JS formatting rules play nicely with PHP tags.

---

## 🛠️ Installation & Setup (XAMPP Environment)

### Step 1: Open in VS Code
1. Open Visual Studio Code.
2. Go to **File -> Open Workspace from File...** and select `healthcare-appointment-system.code-workspace`.
3. VS Code will load the project environment and prompt you to install the recommended extensions. Click **Install All**.

### Step 2: Start MySQL Service
1. Open the **XAMPP Control Panel** on your computer.
2. Click **Start** next to **MySQL**.
   *(Note: The database connection requires MySQL running on default port 3306 with user `root` and no password).*

### Step 3: Run the Application
You can run the app in **two ways**:

#### Option A: Using VS Code Built-in Server (Recommended for Dev)
1. In VS Code, open the Command Palette (`Ctrl+Shift+P` / `Cmd+Shift+P`).
2. Type **Tasks: Run Task** and select it.
3. Choose **Start PHP Dev Server**.
4. Open your web browser and navigate to:
   [http://localhost:8000](http://localhost:8000)

#### Option B: Using XAMPP Apache
1. Move or copy the entire `hospital dashboard` directory into your XAMPP installation directory, inside the `htdocs` folder:
   `C:\xampp\htdocs\hospital-dashboard\`
2. In the XAMPP Control Panel, start **Apache**.
3. Open your browser and navigate to:
   [http://localhost/hospital-dashboard/index.php](http://localhost/hospital-dashboard/index.php)

---

## 🔐 Demo Login Accounts

When the application loads for the first time, it automatically creates the database (`healthcare_system`), imports the schema (`database/healthcare.sql`), and seeds demo accounts. You can log in using:

* **Admin Panel**:
  - **Username**: `admin`
  - **Password**: `admin123`
* **Doctor Portal**:
  - **Username**: `dr_smith`
  - **Password**: `doctor123`
* **Patient Portal**:
  - **Username**: `john_doe`
  - **Password**: `patient123`

---

## 📬 Automated Notifications (Simulation Mode)

By default, the application runs notifications in **Simulation Mode** (configured in [database/config.php](file:///c:/Users/NAVADEEP/OneDrive/Desktop/hospital%20dashboard/database/config.php)):
* **SMS notifications** write plain-text logs directly to: `notifications/sms_log.txt`
* **Email notifications** write plain-text logs directly to: `notifications/email_log.txt`

This allows you to test the entire application out-of-the-box without requiring live Twilio SID or SMTP credentials.

To use live notifications, set `TWILIO_SIMULATE` and `EMAIL_SIMULATE` to `false` in `database/config.php` and fill in your SMTP / Twilio credentials.

---

## 📁 Directory Architecture

```text
hospital dashboard/
│
├── .vscode/                          # VS Code Workspace configurations
│   ├── settings.json                 # Linter paths & formatters
│   ├── launch.json                   # Xdebug debugger targets
│   ├── tasks.json                    # Automations (Server, Composer, Linter)
│   └── extensions.json               # Plugin recommendations
│
├── index.php                         # Modern landing page
├── login.php                         # Login portal
├── register.php                      # Patient registration
├── logout.php                        # Secure session destruction
├── forgot-password.php               # Reset password requester
├── reset-password.php                # Token validator and pass changer
├── dashboard.php                     # Route hub redirector
├── composer.json                     # Package configurations
├── healthcare-appointment-system.code-workspace # VS Code workspace file
│
├── database/
│   ├── config.php                    # Application credentials (SMTP/Twilio)
│   ├── connection.php                # PDO connector & auto-schema installer
│   └── healthcare.sql                # SQL database dump
│
├── includes/
│   ├── header.php                    # HTML headers & dark mode logic
│   ├── footer.php                    # JS CDNs (Chart.js / FullCalendar)
│   ├── navbar.php                    # Top nav with profile avatar
│   ├── sidebar.php                   # Sidebar navigation (role-based)
│   └── auth_check.php                # Auth guard, CSRF & session expiry
│
├── patient/                          # Patient pages (Bookings, Calendar, Rx downloads)
├── doctor/                           # Doctor pages (Schedules, Patient Rx, Shift Hours)
├── admin/                            # Admin pages (KPI dashboards, Analytics, CRUD lists)
├── reports/                          # Exporters (TCPDF PDF / PhpSpreadsheet Excel)
└── notifications/                    # Notification wrappers (SMS, Email, Scheduler)
```
