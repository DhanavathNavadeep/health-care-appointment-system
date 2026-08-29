/**
 * Health Care Appointment System - Enterprise LocalStorage Database Simulator
 * Powered by Deep Technologies
 * Version: v1.0.0 Enterprise Edition
 */

(function() {
    const CLINICAL_DEPARTMENTS = [
        { id: 1, name: 'General Medicine', type: 'clinical', description: 'Primary healthcare and internal diagnostics.' },
        { id: 2, name: 'General Surgery', type: 'clinical', description: 'Surgical interventions for internal pathologies.' },
        { id: 3, name: 'Orthopedics', type: 'clinical', description: 'Bone, joint, and skeletal system treatments.' },
        { id: 4, name: 'Cardiology', type: 'clinical', description: 'Heart and cardiovascular diagnosis.' },
        { id: 5, name: 'Cardiothoracic Surgery', type: 'clinical', description: 'Heart and chest surgical treatments.' },
        { id: 6, name: 'Neurology', type: 'clinical', description: 'Brain, spinal cord, and nervous system care.' },
        { id: 7, name: 'Neurosurgery', type: 'clinical', description: 'Surgical neurology procedures.' },
        { id: 8, name: 'Nephrology', type: 'clinical', description: 'Kidney pathology and dialysis.' },
        { id: 9, name: 'Urology', type: 'clinical', description: 'Urinary tract and male reproductive care.' },
        { id: 10, name: 'Gastroenterology', type: 'clinical', description: 'Digestive system and stomach diagnostics.' },
        { id: 11, name: 'Hepatology', type: 'clinical', description: 'Liver, gallbladder, and biliary tree care.' },
        { id: 12, name: 'Pulmonology', type: 'clinical', description: 'Respiratory system and lungs treatment.' },
        { id: 13, name: 'Endocrinology', type: 'clinical', description: 'Hormonal disorders and diabetes care.' },
        { id: 14, name: 'Rheumatology', type: 'clinical', description: 'Autoimmune and joint diseases.' },
        { id: 15, name: 'Oncology', type: 'clinical', description: 'Cancer diagnosis and medical oncology.' },
        { id: 16, name: 'Radiation Oncology', type: 'clinical', description: 'Cancer radiotherapy procedures.' },
        { id: 17, name: 'Hematology', type: 'clinical', description: 'Blood-related disorders and leukemias.' },
        { id: 18, name: 'Dermatology', type: 'clinical', description: 'Skin disorders and cosmetic dermatology.' },
        { id: 19, name: 'Venereology', type: 'clinical', description: 'Sexually transmitted infections.' },
        { id: 20, name: 'Pediatrics', type: 'clinical', description: 'Child growth, wellness, and medicine.' },
        { id: 21, name: 'Neonatology', type: 'clinical', description: 'Newborn and infant intensive care.' },
        { id: 22, name: 'Obstetrics', type: 'clinical', description: 'Pregnancy and maternity management.' },
        { id: 23, name: 'Gynecology', type: 'clinical', description: 'Female reproductive system medicine.' },
        { id: 24, name: 'Fertility & IVF', type: 'clinical', description: 'Infertility solutions and assisted reproduction.' },
        { id: 25, name: 'ENT (Ear, Nose & Throat)', type: 'clinical', description: 'Otolaryngology and neck diagnostics.' },
        { id: 26, name: 'Ophthalmology', type: 'clinical', description: 'Eye health, vision, and surgeries.' },
        { id: 27, name: 'Dentistry', type: 'clinical', description: 'Oral hygiene, dental care, and alignments.' },
        { id: 28, name: 'Oral & Maxillofacial Surgery', type: 'clinical', description: 'Complex mouth and jaw surgeries.' },
        { id: 29, name: 'Psychiatry', type: 'clinical', description: 'Mental health and psychiatric counseling.' },
        { id: 30, name: 'Psychology', type: 'clinical', description: 'Behavioral and clinical psychology therapies.' },
        { id: 31, name: 'Physiotherapy', type: 'clinical', description: 'Physical rehabilitation and exercises.' },
        { id: 32, name: 'Occupational Therapy', type: 'clinical', description: 'Daily activity support rehabilitation.' },
        { id: 33, name: 'Speech Therapy', type: 'clinical', description: 'Speech pathology and swallowing training.' },
        { id: 34, name: 'Rehabilitation Medicine', type: 'clinical', description: 'Comprehensive recovery programs.' },
        { id: 35, name: 'Pain Management', type: 'clinical', description: 'Chronic pain relief and anesthesiology.' },
        { id: 36, name: 'Sports Medicine', type: 'clinical', description: 'Athletic injury therapies and prevention.' },
        { id: 37, name: 'Plastic Surgery', type: 'clinical', description: 'Reconstructive tissue operations.' },
        { id: 38, name: 'Cosmetic Surgery', type: 'clinical', description: 'Aesthetic body enhancements.' },
        { id: 39, name: 'Emergency Medicine', type: 'clinical', description: 'Trauma and immediate clinical care.' },
        { id: 40, name: 'Trauma Care', type: 'clinical', description: 'Accident and shock response medicine.' },
        { id: 41, name: 'Intensive Care Unit (ICU)', type: 'clinical', description: 'Critical life support environments.' },
        { id: 42, name: 'NICU', type: 'clinical', description: 'Neonatal ICU setups.' },
        { id: 43, name: 'PICU', type: 'clinical', description: 'Pediatric ICU setups.' },
        { id: 44, name: 'Burns Unit', type: 'clinical', description: 'Specialized burn injury healing.' },
        { id: 45, name: 'Palliative Care', type: 'clinical', description: 'End-of-life care and comfort management.' },
        { id: 46, name: 'Geriatrics', type: 'clinical', description: 'Elderly medical care and assistance.' },
        { id: 47, name: 'Infectious Diseases', type: 'clinical', description: 'Bacterial and viral disease control.' },
        { id: 48, name: 'Allergy & Immunology', type: 'clinical', description: 'Allergic reactions and immune tracking.' },
        { id: 49, name: 'Nutrition & Dietetics', type: 'clinical', description: 'Dietary planning and clinical nutrition.' }
    ];

    const DIAGNOSTIC_DEPARTMENTS = [
        { id: 50, name: 'Laboratory', type: 'diagnostic', description: 'Hematology and biochemistry testing.' },
        { id: 51, name: 'Pathology', type: 'diagnostic', description: 'Tissue and biopsy evaluations.' },
        { id: 52, name: 'Microbiology', type: 'diagnostic', description: 'Culture and pathogen checking.' },
        { id: 53, name: 'Biochemistry', type: 'diagnostic', description: 'Blood chemical panel analysis.' },
        { id: 54, name: 'Radiology', type: 'diagnostic', description: 'X-Ray, MRI, and CT imaging.' },
        { id: 55, name: 'MRI', type: 'diagnostic', description: 'Magnetic resonance imaging scans.' },
        { id: 56, name: 'CT Scan', type: 'diagnostic', description: 'Computed tomography scans.' },
        { id: 57, name: 'Ultrasound', type: 'diagnostic', description: 'Ultrasonography imaging.' },
        { id: 58, name: 'X-Ray', type: 'diagnostic', description: 'Digital X-Ray radiography.' },
        { id: 59, name: 'ECG', type: 'diagnostic', description: 'Electrocardiogram heart tracking.' },
        { id: 60, name: 'EEG', type: 'diagnostic', description: 'Electroencephalogram brainwave tracking.' },
        { id: 61, name: 'ECHO', type: 'diagnostic', description: 'Echocardiography heart imaging.' },
        { id: 62, name: 'TMT', type: 'diagnostic', description: 'Treadmill stress test cardiographs.' },
        { id: 63, name: 'Mammography', type: 'diagnostic', description: 'Breast cancer diagnostic screenings.' },
        { id: 64, name: 'Blood Bank', type: 'diagnostic', description: 'Blood group matching and storage.' }
    ];

    const SUPPORT_DEPARTMENTS = [
        { id: 65, name: 'Pharmacy', type: 'support', description: 'Medicine distribution and inventory.' },
        { id: 66, name: 'Ambulance Services', type: 'support', description: 'Emergency transport response.' },
        { id: 67, name: 'Reception', type: 'support', description: 'Patient inquiries and registrations.' },
        { id: 68, name: 'Billing', type: 'support', description: 'Invoice settlement and payment logging.' },
        { id: 69, name: 'Insurance Desk', type: 'support', description: 'Insurance authorization and card check.' },
        { id: 70, name: 'Medical Records', type: 'support', description: 'Electronic medical data filing.' },
        { id: 71, name: 'Admission Desk', type: 'support', description: 'Patient ward and bed allocations.' },
        { id: 72, name: 'Discharge Desk', type: 'support', description: 'Post-treatment patient release.' },
        { id: 73, name: 'Housekeeping', type: 'support', description: 'Sanitization and hospital cleanliness.' },
        { id: 74, name: 'Biomedical Engineering', type: 'support', description: 'Clinical equipment maintenance.' },
        { id: 75, name: 'Maintenance', type: 'support', description: 'Facility maintenance and utilities.' },
        { id: 76, name: 'Security', type: 'support', description: 'Hospital monitoring and guard roster.' },
        { id: 77, name: 'Human Resources', type: 'support', description: 'Staff recruiting and payroll.' },
        { id: 78, name: 'Finance', type: 'support', description: 'Accounts, budgets, and audit reviews.' },
        { id: 79, name: 'Accounts', type: 'support', description: 'Daily ledger entry and GST filing.' },
        { id: 80, name: 'Purchase', type: 'support', description: 'Hospital procurement and orders.' },
        { id: 81, name: 'Inventory', type: 'support', description: 'Stock monitoring and supplies.' },
        { id: 82, name: 'IT Department', type: 'support', description: 'Software portals and network security.' },
        { id: 83, name: 'Quality Assurance', type: 'support', description: 'Healthcare compliance check.' },
        { id: 84, name: 'Administration', type: 'support', description: 'Corporate governance and planning.' }
    ];

    const ALL_DEPT = [...CLINICAL_DEPARTMENTS, ...DIAGNOSTIC_DEPARTMENTS, ...SUPPORT_DEPARTMENTS];

    const DEFAULT_DB = {
        users: [
            { id: 1, username: 'admin', email: 'admin@deeptech.com', password: 'password123', role: 'admin', status: 'active', phone: '555-0100' },
            { id: 2, username: 'dr_smith', email: 'smith@deeptech.com', password: 'password123', role: 'doctor_admin', status: 'active', phone: '555-3333' },
            { id: 3, username: 'john_doe', email: 'john@deeptech.com', password: 'password123', role: 'patient', status: 'active', phone: '555-1111' },
            { id: 4, username: 'receptionist', email: 'reception@deeptech.com', password: 'password123', role: 'reception_admin', status: 'active', phone: '555-4444' },
            { id: 5, username: 'pharmacy_admin', email: 'pharm@deeptech.com', password: 'password123', role: 'pharmacy_admin', status: 'active', phone: '555-5555' },
            { id: 6, username: 'billing_admin', email: 'bill@deeptech.com', password: 'password123', role: 'billing_admin', status: 'active', phone: '555-6666' },
            { id: 7, username: 'laboratory_admin', email: 'lab@deeptech.com', password: 'password123', role: 'laboratory_admin', status: 'active', phone: '555-7777' },
            { id: 8, username: 'hr_admin', email: 'hr@deeptech.com', password: 'password123', role: 'hr_admin', status: 'active', phone: '555-8888' }
        ],
        admins: [
            { id: 1, user_id: 1, first_name: 'Super', last_name: 'Admin', phone: '555-0100' }
        ],
        hospitals: [
            { id: 1, name: 'Deep Technologies General Hospital', code: 'HSP000001', phone: '555-9000', email: 'hospital@deeptech.com', address: 'Inorbit Colony, Madhapur, Hyderabad, Telangana, 500081, India', status: 'active', license: 'LIC-90284', category: 'Multi-Specialty', type: 'Private', established: 2018, owner: 'Deep Technologies Pvt Ltd', mandal: 'Serilingampally', district: 'Rangareddy', state: 'Telangana', pincode: '500081', lat: 17.4485, lng: 78.3741, branches_count: 3, depts_count: 64, docs_count: 24, beds_count: 150, icu_beds_count: 20, emergency_beds: 15, blood_bank: 'Yes', pharmacy: 'Yes', laboratory: 'Yes', logo: 'favicon.ico' }
        ],
        hospital_branches: [
            { id: 1, hospital_id: 1, name: 'Madhapur OPD Branch', address: 'Madhapur Center, Hyderabad', phone: '555-0190', email: 'madhapur@deeptech.com', lat: 17.4485, lng: 78.3741 },
            { id: 2, hospital_id: 1, name: 'Kondapur General OPD', address: 'Kondapur Main Road, Hyderabad', phone: '555-0195', email: 'kondapur@deeptech.com', lat: 17.4622, lng: 78.3568 }
        ],
        departments: ALL_DEPT,
        patients: [
            { id: 1, user_id: 3, first_name: 'John', last_name: 'Doe', phone: '555-1111', dob: '1990-01-01', gender: 'male', address: '789 Elm St, Hyderabad', blood_group: 'O+', insurance_num: 'INS-90184-22', emergency_contact: 'Mary Doe (555-2222)' }
        ],
        doctors: [
            { id: 1, user_id: 2, clinic_id: 1, department_id: 4, first_name: 'Sarah', last_name: 'Smith', phone: '555-3333', specialization: 'Cardiology', experience_years: 12, bio: 'Board-certified cardiac clinical expert.', consultation_fee: 150.00, available_days: 'Monday,Tuesday,Wednesday,Thursday,Friday', available_from: '09:00', available_to: '17:00', status: 'Available', reg_num: 'MCI-89201', room_number: 'RM-304' },
            { id: 2, user_id: 0, clinic_id: 1, department_id: 20, first_name: 'Robert', last_name: 'Jones', phone: '555-8888', specialization: 'Pediatrics', experience_years: 8, bio: 'Dedicated child clinical specialist.', consultation_fee: 100.00, available_days: 'Monday,Wednesday,Friday', available_from: '10:00', available_to: '16:00', status: 'Available', reg_num: 'MCI-77382', room_number: 'RM-102' }
        ],
        appointments: [
            { id: 1, patient_id: 1, doctor_id: 1, clinic_id: 1, appointment_date: new Date().toISOString().split('T')[0], appointment_time: '10:00', consultation_type: 'clinic', status: 'confirmed', reason: 'Routine cardiovascular checkup', notes: 'Keep history documents handy.', video_room: 'room_cardio_101', token_number: 'TK-102', qr_token: 'qr_abc123xyz' }
        ],
        appointment_tokens: [
            { id: 1, appointment_id: 1, token_number: 'TK-102', status: 'waiting', called_at: null }
        ],
        medical_records: [
            { id: 1, patient_id: 1, doctor_id: 1, visit_date: '2026-06-10', diagnosis: 'Mild Hypertension', treatment: 'Prescribed Lisinopril 10mg once daily. Reduce sodium intake.', notes: 'Patient to follow up in 2 weeks.' }
        ],
        prescriptions: [
            { id: 1, appointment_id: 1, patient_id: 1, doctor_id: 1, medicine_name: 'Lisinopril 10mg', dosage: '10mg', frequency: 'Once daily', duration: '30 days', instructions: 'Take in the morning with food.', doctor_signature: 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAGQ...', qr_verify_code: 'Rx_178392019482_8122' }
        ],
        medicines: [
            { id: 1, name: 'Lisinopril 10mg', stock_qty: 480, expiry_date: '2027-12-31', supplier_name: 'Med Labs Inc', price: 12.50 },
            { id: 2, name: 'Amoxicillin 500mg', stock_qty: 12, expiry_date: '2026-07-15', supplier_name: 'Pharma Suppliers Ltd', price: 18.00 },
            { id: 3, name: 'Metformin 500mg', stock_qty: 600, expiry_date: '2026-08-15', supplier_name: 'Astra Biotech', price: 8.20 }
        ],
        lab_tests: [
            { id: 1, name: 'Complete Blood Count (CBC)', cost: 45.00, description: 'Basic routine blood count values.' },
            { id: 2, name: 'Electrocardiogram (ECG)', cost: 75.00, description: 'Vascular heart rhythm check.' }
        ],
        lab_reports: [
            { id: 1, patient_id: 1, test_id: 1, report_path: '', status: 'completed', uploaded_at: '2026-06-12 14:30:00' }
        ],
        payments: [
            { id: 1, appointment_id: 1, patient_id: 1, amount: 150.00, payment_method: 'UPI', status: 'completed', transaction_id: 'TXN-902848201', paid_at: '2026-06-25 10:05:00', cgst: 13.50, sgst: 13.50, gross: 177.00 }
        ],
        doctor_attendance: [
            { id: 1, doctor_id: 1, check_in: new Date().toISOString().split('T')[0] + ' 08:55:00', check_out: null, lat: 17.4485, lng: 78.3741, status: 'verified' }
        ],
        notifications: [
            { id: 1, user_id: 3, type: 'email', recipient: 'john@deeptech.com', message: 'Your appointment is confirmed for tomorrow.', status: 'sent', sent_at: '2026-06-24 18:00:00' }
        ],
        verification_requests: [
            { id: 1, user_id: 2, document_type: 'license', document_number: 'MCI-194820-22', file_path: '#', status: 'approved', reviewed_by: 1, reviewed_at: '2026-06-23 10:00:00' }
        ],
        settings: [
            { id: 1, name: 'auto_approve_verifications', value: '1' },
            { id: 2, name: 'sms_alerts_enabled', value: '1' }
        ],
        beds: [
            { id: 1, room_number: 'RM-301', type: 'ICU', status: 'occupied', patient_id: 1 },
            { id: 2, room_number: 'RM-302', type: 'ICU', status: 'available', patient_id: null },
            { id: 3, room_number: 'RM-105', type: 'General Ward', status: 'available', patient_id: null },
            { id: 4, room_number: 'RM-201', type: 'Private Room', status: 'available', patient_id: null }
        ],
        ot_schedules: [
            { id: 1, room: 'OT-01', surgeon_id: 1, patient_id: 1, operation_time: '2026-06-26 09:00', status: 'scheduled' }
        ],
        emergencies: [
            { id: 1, patient_name: 'David Miller', contact: '555-9988', location: 'Madhapur Circle', status: 'ambulance_dispatched', severity: 'critical' }
        ],
        audit_logs: [
            { id: 1, user_id: 1, action: 'system_login', details: 'Successful administrator login', ip_address: '192.168.1.1', device: 'Windows / Chrome', created_at: '2026-06-25 09:00:00' }
        ],
        family_members: [
            { id: 1, patient_id: 1, name: 'Mary Doe', relationship: 'Spouse', dob: '1992-05-15' }
        ],
        vaccinations: [
            { id: 1, patient_id: 1, vaccine_name: 'Covid-19 Booster', dose_number: 3, date_given: '2026-01-10' },
            { id: 2, patient_id: 1, vaccine_name: 'Hepatitis B', dose_number: 1, date_given: '2025-11-20' }
        ],
        allergies: [
            { id: 1, patient_id: 1, allergen: 'Penicillin', severity: 'high', reaction: 'Skin rashes & hives' }
        ],
        insurance: [
            { id: 1, patient_id: 1, policy_number: 'INS-90184-22', provider: 'Star Health Care Ltd', expiry_date: '2028-12-31', cover_amount: 50000.00 }
        ],
        leaves: [
            { id: 1, doctor_id: 1, start_date: '2026-07-01', end_date: '2026-07-03', reason: 'Medical conference attendance', status: 'approved' }
        ],
        hospital_staff: [
            { id: 1, hospital_id: 1, first_name: 'Aravind', last_name: 'Kumar', role: 'receptionist', status: 'active', code: 'EMP000001' }
        ],
        hospital_documents: [
            { id: 1, hospital_id: 1, title: 'NOC License Cert', doc_type: 'License', file_name: 'noc_certificate.pdf', uploaded_at: '2026-06-20 11:00:00' }
        ]
    };

    function init() {
        for (let key in DEFAULT_DB) {
            if (!localStorage.getItem('hce_' + key)) {
                localStorage.setItem('hce_' + key, JSON.stringify(DEFAULT_DB[key]));
            }
        }
    }

    init();

    window.db = {
        get: function(table) {
            const data = localStorage.getItem('hce_' + table);
            return data ? JSON.parse(data) : [];
        },
        save: function(table, data) {
            localStorage.setItem('hce_' + table, JSON.stringify(data));
        },
        insert: function(table, item) {
            const list = this.get(table);
            item.id = list.length > 0 ? Math.max(...list.map(o => o.id)) + 1 : 1;
            if (!item.created_at) {
                item.created_at = new Date().toISOString().replace('T', ' ').substring(0, 19);
            }
            list.push(item);
            this.save(table, list);
            return item;
        },
        update: function(table, id, updatedFields) {
            const list = this.get(table);
            const index = list.findIndex(o => o.id === parseInt(id));
            if (index !== -1) {
                list[index] = { ...list[index], ...updatedFields };
                this.save(table, list);
                return list[index];
            }
            return null;
        },
        delete: function(table, id) {
            let list = this.get(table);
            list = list.filter(o => o.id !== parseInt(id));
            this.save(table, list);
        },
        getUID: function(table, id) {
            let prefix = 'EMP';
            if (table === 'hospitals') prefix = 'HSP';
            else if (table === 'doctors') prefix = 'DOC';
            else if (table === 'patients') prefix = 'PAT';
            else if (table === 'appointments') prefix = 'APT';
            else if (table === 'appointment_tokens') prefix = 'TOK';
            else if (table === 'prescriptions') prefix = 'PRS';
            else if (table === 'billing') prefix = 'INV';
            else if (table === 'lab_reports') prefix = 'LAB';
            else if (table === 'payments') prefix = 'PAY';
            else if (table === 'departments') prefix = 'DPT';
            
            return prefix + String(id).padStart(6, '0');
        },
        getSession: function() {
            const session = sessionStorage.getItem('hce_session');
            return session ? JSON.parse(session) : null;
        },
        login: function(identifier, password, isOtp = false) {
            const failedAttempts = parseInt(sessionStorage.getItem('failed_attempts_' + identifier) || '0');
            if (failedAttempts >= 3) {
                return { success: false, message: 'Account locked due to 3 failed attempts. Please contact admin.' };
            }

            const users = this.get('users');
            let user;
            if (isOtp) {
                if (password !== '123456') {
                    return { success: false, message: 'Invalid OTP code. Please enter 123456.' };
                }
                user = users.find(u => 
                    u.username.toLowerCase() === identifier.toLowerCase() || 
                    u.email.toLowerCase() === identifier.toLowerCase() || 
                    (u.phone && u.phone.replace(/[-\s]/g, '') === identifier.replace(/[-\s]/g, ''))
                );
            } else {
                user = users.find(u => 
                    (u.username.toLowerCase() === identifier.toLowerCase() || 
                     u.email.toLowerCase() === identifier.toLowerCase() || 
                     (u.phone && u.phone.replace(/[-\s]/g, '') === identifier.replace(/[-\s]/g, ''))) && 
                    u.password === password
                );
            }
            
            if (user) {
                sessionStorage.removeItem('failed_attempts_' + identifier);
                
                let displayName = user.username;
                let profileId = 0;
                
                if (user.role === 'patient') {
                    const patients = this.get('patients');
                    const profile = patients.find(p => p.user_id === user.id);
                    if (profile) {
                        displayName = profile.first_name + ' ' + profile.last_name;
                        profileId = profile.id;
                    }
                } else if (user.role === 'doctor_admin' || user.role === 'doctor') {
                    const doctors = this.get('doctors');
                    const profile = doctors.find(d => d.user_id === user.id);
                    if (profile) {
                        displayName = 'Dr. ' + profile.first_name + ' ' + profile.last_name;
                        profileId = profile.id;
                    }
                } else if (user.role === 'admin') {
                    const admins = this.get('admins');
                    const profile = admins.find(a => a.user_id === user.id);
                    if (profile) {
                        displayName = profile.first_name + ' ' + profile.last_name;
                        profileId = profile.id;
                    }
                }
                
                const sessionData = {
                    user_id: user.id,
                    username: user.username,
                    email: user.email,
                    role: user.role,
                    display_name: displayName,
                    profile_id: profileId
                };
                
                sessionStorage.setItem('pending_hce_session', JSON.stringify(sessionData));
                
                return { success: true, pending2FA: true, role: user.role };
            } else {
                if (isOtp) {
                    return { success: false, message: 'No registered user matches this identifier.' };
                }
                const newAttempts = failedAttempts + 1;
                sessionStorage.setItem('failed_attempts_' + identifier, newAttempts);
                
                this.insert('audit_logs', {
                    user_id: 0,
                    action: 'failed_login_attempt',
                    details: `Failed login attempt for identifier: ${identifier}. Attempt: ${newAttempts}`,
                    ip_address: '192.168.1.100',
                    device: 'Desktop / Chrome'
                });
                
                return { success: false, message: `Invalid credentials. Attempt ${newAttempts} of 3.` };
            }
        },
        verify2FA: function(code) {
            const pending = sessionStorage.getItem('pending_hce_session');
            if (pending) {
                const sessionData = JSON.parse(pending);
                sessionStorage.setItem('hce_session', pending);
                sessionStorage.removeItem('pending_hce_session');
                
                this.insert('audit_logs', {
                    user_id: sessionData.user_id,
                    action: 'login_2fa_success',
                    details: 'User 2FA login verified',
                    ip_address: '192.168.1.100',
                    device: 'Desktop / Chrome'
                });
                
                return { success: true, role: sessionData.role };
            }
            return { success: false, message: 'No active session pending validation.' };
        },
        logout: function() {
            sessionStorage.removeItem('hce_session');
        },
        requireRole: function(allowedRoles, redirectPath = '../login.html') {
            const session = this.getSession();
            if (!session) {
                window.location.href = redirectPath;
                return null;
            }
            const normalizedRole = (session.role === 'doctor_admin') ? 'doctor' : session.role;
            const normalizedAllowed = allowedRoles.map(r => r === 'doctor' ? 'doctor_admin' : r);
            
            if (!allowedRoles.includes(session.role) && !normalizedAllowed.includes(session.role)) {
                if (session.role === 'admin') window.location.href = '../admin/dashboard.html';
                else if (session.role === 'doctor_admin' || session.role === 'doctor') window.location.href = '../doctor/dashboard.html';
                else if (session.role === 'patient') window.location.href = '../patient/dashboard.html';
                else window.location.href = redirectPath;
                return null;
            }
            return session;
        }
    };
})();
