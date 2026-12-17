SET NAMES utf8mb4;

INSERT INTO Users (user_id, name, email, password_hash, role, status) VALUES
(1, 'مدير النظام', 'admin@st.aabu.edu.jo', '$2y$10$q.jouVXy.yBBNoyE6N3qzuanMR5PhAaEBA6zjOdxqutObrdgPsy36', 'Admin',   'Active'),
(2, 'أحمد علي',    'ahmad@st.aabu.edu.jo', '$2y$10$LOraSq9RPd/n3dxW3.BJ4.VWujo7sSn85tkg12sgPzNJ8Xe5pIreG', 'Student', 'Active'),
(3, 'سارة محمد',   'sara@st.aabu.edu.jo',  '$2y$10$LOraSq9RPd/n3dxW3.BJ4.VWujo7sSn85tkg12sgPzNJ8Xe5pIreG', 'Student', 'Active'),
(4, 'عمر خالد',    'omar@st.aabu.edu.jo',  '$2y$10$LOraSq9RPd/n3dxW3.BJ4.VWujo7sSn85tkg12sgPzNJ8Xe5pIreG', 'Student', 'Active'),
(5, 'طالب موقوف',  'blocked@st.aabu.edu.jo','$2y$10$LOraSq9RPd/n3dxW3.BJ4.VWujo7sSn85tkg12sgPzNJ8Xe5pIreG', 'Student', 'Suspended');

INSERT INTO Categories (category_id, name) VALUES
(1, 'علم الحاسوب'),
(2, 'الرياضيات'),
(3, 'الفيزياء'),
(4, 'اللغة الإنجليزية'),
(5, 'إدارة الأعمال'),
(6, 'نظم المعلومات الحاسوبية'),
(7, 'هندسة البرمجيات'),
(8, 'الأمن السيبراني'),
(9, 'الكيمياء'),
(10, 'الأحياء'),
(11, 'الهندسة المدنية'),
(12, 'الهندسة الكهربائية'),
(13, 'الهندسة الميكانيكية'),
(14, 'المحاسبة'),
(15, 'الاقتصاد'),
(16, 'التسويق'),
(17, 'العلوم المالية والمصرفية'),
(18, 'اللغة العربية'),
(19, 'التاريخ'),
(20, 'الجغرافيا'),
(21, 'العلوم التربوية'),
(22, 'الشريعة'),
(23, 'القانون'),
(24, 'التمريض'),
(25, 'متطلبات جامعة'),
(26, 'أخرى');

INSERT INTO Books (book_id, seller_id, category_id, title, price, book_condition, status) VALUES
(1, 2, 1, 'هندسة البرمجيات - الطبعة العاشرة', 8.00,  'Good',       'Available'),
(2, 2, 1, 'أنظمة قواعد البيانات',              12.00, 'New',        'Available'),
(3, 3, 2, 'التفاضل والتكامل 1',               5.00,  'Acceptable', 'Reserved'),
(4, 3, 1, 'هياكل البيانات',                   7.00,  'Good',       'Available'),
(5, 4, 2, 'الجبر الخطي',                      6.00,  'Good',       'Available'),
(6, 4, 1, 'أنظمة التشغيل',                    9.00,  'Good',       'Available'),
(7, 2, 3, 'الفيزياء العامة',                  4.50,  'Acceptable', 'Available'),
(8, 3, 4, 'English for IT',                   3.00,  'New',        'Available');

INSERT INTO PurchaseRequests (buyer_id, book_id, status) VALUES
(3, 1, 'Pending'),
(4, 1, 'Pending'),
(2, 3, 'Accepted'),
(4, 3, 'Rejected'),
(2, 6, 'Pending');
