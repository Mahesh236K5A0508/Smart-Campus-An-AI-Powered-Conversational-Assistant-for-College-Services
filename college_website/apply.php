<?php
$hideNavbar = true;
require_once __DIR__ . "/includes/header.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>B Category Application - Ideal Institute of Technology</title>
    <style>
        /* --- CSS VARIABLES & RESET --- */
        :root {
            --primary-color: #1a237e; /* Professional Deep Blue */
            --accent-color: #e8eaf6;  /* Light Tint */
            --text-dark: #333333;
            --text-light: #666666;
            --border-color: #dddddd;
            --error-color: #d32f2f;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            outline: none;
        }

        body {
            font-family: 'Segoe UI', 'Roboto', Helvetica, Arial, sans-serif;
            background-color: #f0f2f5;
            color: var(--text-dark);
            padding: 20px;
            display: flex;
            justify-content: center;
        }

        /* --- MAIN CONTAINER (The Paper) --- */
        .paper {
            background: var(--white);
            width: 100%;
            max-width: 210mm; /* A4 Width */
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
            position: relative;
        }

        /* --- HEADER SECTION --- */
        header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 20px;
        }

        header h2 {
            color: var(--primary-color);
            font-size: 24px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        header h3 {
            font-size: 16px;
            color: var(--text-dark);
            margin-bottom: 10px;
        }

        .badge-code {
            display: inline-block;
            background: var(--primary-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .form-title {
            font-size: 18px;
            font-weight: bold;
            text-decoration: underline;
            margin-top: 5px;
        }

        /* --- FORM LAYOUTS --- */
        .section-header {
            background-color: var(--accent-color);
            color: var(--primary-color);
            padding: 8px 15px;
            font-weight: bold;
            margin: 25px 0 15px 0;
            border-left: 5px solid var(--primary-color);
            font-size: 14px;
            text-transform: uppercase;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 15px;
        }

        .col {
            flex: 1;
            min-width: 250px;
            display: flex;
            flex-direction: column;
        }

        .col-small {
            flex: 0 0 120px;
        }

        .col-auto {
            flex: 0 0 auto;
        }

        /* --- INPUTS & LABELS --- */
        label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        label span.required {
            color: var(--error-color);
        }

        input[type="text"],
        input[type="email"],
        input[type="number"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 14px;
            background-color: #fafafa;
            transition: all 0.3s ease;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary-color);
            background-color: #fff;
            box-shadow: 0 0 0 3px rgba(26, 35, 126, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        /* --- RADIO & CHECKBOX GROUPS --- */
        .radio-group {
            display: flex;
            gap: 20px;
            padding: 10px 0;
        }

        .radio-item {
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            font-weight: normal;
        }
        
        input[type="radio"], input[type="checkbox"] {
            cursor: pointer;
            accent-color: var(--primary-color);
            width: 16px;
            height: 16px;
        }

        /* --- PHOTO AREA --- */
        .photo-wrapper {
            float: right;
            width: 150px;
            height: 180px;
            border: 2px dashed #bbb;
            border-radius: 4px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #888;
            font-size: 12px;
            margin-left: 20px;
            margin-bottom: 10px;
            background: #fdfdfd;
            position: relative;
            overflow: hidden;
        }

        .photo-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: none;
        }

        .photo-wrapper input {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        /* --- TABLES --- */
        .table-container {
            overflow-x: auto;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            border: 1px solid #ccc;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 8px;
        }

        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            text-align: center;
        }

        td input {
            border: none;
            background: transparent;
            padding: 5px;
            width: 100%;
            font-family: inherit;
        }

        td input:focus {
            background-color: #eef;
            border-radius: 2px;
        }

        /* --- DECLARATIONS --- */
        .declaration-text {
            background: #fafafa;
            padding: 15px;
            border: 1px solid var(--border-color);
            border-left: 4px solid var(--primary-color);
            font-size: 13px;
            text-align: justify;
            line-height: 1.6;
            margin-bottom: 10px;
        }

        /* --- SIGNATURE AREA --- */
        .signature-section {
            margin-top: 40px;
            padding-top: 20px;
        }

        .sig-row {
            display: flex;
            justify-content: space-between;
        }

        .sig-block {
            width: 45%;
            text-align: center;
        }

        .sig-inputs {
            display: flex;
            justify-content: space-around;
            margin-bottom: 5px;
        }

        .sig-inputs input {
            width: 45%;
            border: none;
            border-bottom: 1px dotted #999;
            border-radius: 0;
            background: transparent;
            text-align: center;
        }

        .sig-line {
            border-top: 2px solid #000;
            margin-top: 30px;
            padding-top: 5px;
            font-weight: bold;
            font-size: 14px;
        }

        /* --- BUTTONS --- */
        .actions {
            margin-top: 30px;
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.2s;
            margin: 0 10px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #0d1556;
            transform: translateY(-1px);
        }

        .btn-reset {
            background-color: #e0e0e0;
            color: #333;
        }

        .btn-reset:hover {
            background-color: #d0d0d0;
        }

        .btn-download {
            background-color: #2e7d32;
            color: white;
        }

        .btn-download:hover {
            background-color: #1b5e20;
            transform: translateY(-1px);
        }

        /* --- TOAST NOTIFICATION --- */
        #toast {
            visibility: hidden;
            min-width: 250px;
            background-color: #323232;
            color: #fff;
            text-align: center;
            border-radius: 4px;
            padding: 16px;
            position: fixed;
            z-index: 1;
            left: 50%;
            bottom: 30px;
            transform: translateX(-50%);
            font-size: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        #toast.show {
            visibility: visible;
            animation: fadein 0.5s, fadeout 0.5s 2.5s;
        }

        @keyframes fadein {
            from {bottom: 0; opacity: 0;}
            to {bottom: 30px; opacity: 1;}
        }

        @keyframes fadeout {
            from {bottom: 30px; opacity: 1;}
            to {bottom: 0; opacity: 0;}
        }

        /* --- PRINT MEDIA QUERY --- */
        @media print {
            body {
                background: none;
                padding: 0;
                display: block;
            }
            .paper {
                box-shadow: none;
                width: 100%;
                max-width: 100%;
                border: none;
                padding: 0;
                margin: 0;
            }
            .actions {
                display: none;
            }
            input, select, textarea {
                border: 1px solid transparent;
            }
            /* Add underline for inputs specifically for print */
            input, select, textarea {
                border-bottom: 1px solid #000;
                border-radius: 0;
                background: transparent !important;
                padding-left: 0;
            }
            table th {
                background-color: #ddd !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                color: #000 !important;
            }
            .photo-wrapper {
                border: 1px solid #000;
            }
            .section-header {
                background: #eee;
                border-left: 5px solid #000;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* =============================================
               HIDE CHATBOT, SCROLL ARROWS & ALL FLOATING UI ON PRINT
               ============================================= */
            /* Generic chatbot/widget selectors */
            [class*="chat"],
            [id*="chat"],
            [class*="chatbot"],
            [id*="chatbot"],
            [class*="widget"],
            [id*="widget"],
            [class*="bot"],
            [id*="bot"],
            /* Tawk.to */
            #tawkchat-container,
            #tawk-bubble-container,
            .tawk-min-container,
            .tawk-bubble,
            /* Tidio */
            #tidio-chat,
            #tidio-chat-iframe,
            /* Freshchat */
            #fc_frame,
            #freshworks-container,
            /* Intercom */
            #intercom-container,
            .intercom-lightweight-app,
            /* Crisp */
            .crisp-client,
            #crisp-chatbox,
            /* Zendesk */
            #launcher,
            #webWidget,
            /* LiveChat */
            #chat-widget-container,
            /* HubSpot */
            #hubspot-messages-iframe-container,
            /* iframes (most chatbots use them) */
            iframe,
            /* ---- SCROLL ARROWS / SCROLL-TO-TOP BUTTONS ---- */
            [class*="scroll"],
            [id*="scroll"],
            [class*="scroll-top"],
            [id*="scroll-top"],
            [class*="scrollTop"],
            [id*="scrollTop"],
            [class*="back-to-top"],
            [id*="back-to-top"],
            [class*="backToTop"],
            [id*="backToTop"],
            [class*="go-top"],
            [id*="go-top"],
            [class*="arrow-up"],
            [id*="arrow-up"],
            [class*="arrow-down"],
            [id*="arrow-down"],
            [class*="scroll-btn"],
            [id*="scroll-btn"],
            [class*="scroll-arrow"],
            [id*="scroll-arrow"],
            /* All fixed/absolute floating elements */
            [style*="position: fixed"],
            [style*="position:fixed"] {
                display: none !important;
                visibility: hidden !important;
            }
        }

        @media (max-width: 768px) {
            .paper { padding: 20px; }
            .photo-wrapper { float: none; margin: 0 auto 20px auto; }
            .row { flex-direction: column; gap: 10px; }
            .col { min-width: 100%; }
            .sig-row { flex-direction: column; gap: 30px; }
            .sig-block { width: 100%; }
        }
    </style>
</head>
<body>

<div class="paper">
    <header>
        <span class="badge-code">Code: IDEL</span>
        <h2>Ideal Institute of Technology</h2>
        <h3>Vidyutnagar, Kakinada</h3>
        <div class="form-title">B Category Application (2023-24)</div>
    </header>

    <form id="admissionForm">
        
        <!-- PHOTO SECTION -->
        <div class="photo-wrapper">
            <span>Click to Upload<br>Passport Photo</span>
            <input type="file" accept="image/*" onchange="previewImage(event)">
            <img id="photoPreview" alt="Candidate Photo">
        </div>

        <!-- SECTION 1: PERSONAL DETAILS -->
        <div class="section-header">Personal Details</div>

        <div class="row">
            <div class="col col-full">
                <label for="candidateName">Name of the Candidate <span class="required">*</span></label>
                <input type="text" id="candidateName" placeholder="Enter Full Name" required>
            </div>
        </div>

        <div class="row">
            <div class="col col-small">
                <label for="dob">DOB <span class="required">*</span></label>
                <input type="date" id="dob" required>
            </div>
            <div class="col">
                <label>Sex <span class="required">*</span></label>
                <div class="radio-group">
                    <label class="radio-item"><input type="radio" name="sex" value="Male" required> Male</label>
                    <label class="radio-item"><input type="radio" name="sex" value="Female"> Female</label>
                </div>
            </div>
            <div class="col">
                <label for="branch">Branch <span class="required">*</span></label>
                <select id="branch" required>
                    <option value="">-- Select Branch --</option>
                    <option value="CSE">CSE</option>
                    <option value="CSE (AI)">CSE (Artificial Intelligence)</option>
                    <option value="COMP.SC">COMP.SC</option>
                    <option value="ECE">ECE</option>
                    <option value="MECH">MECH</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col col-small">
                <label for="category">Category</label>
                <select id="category">
                    <option value="Convener">Convener</option>
                    <option value="Management">Management</option>
                </select>
            </div>
            <div class="col">
                <label>Fee Reimbursement</label>
                <div class="radio-group">
                    <label class="radio-item"><input type="radio" name="fee" value="Yes"> Yes</label>
                    <label class="radio-item"><input type="radio" name="fee" value="No"> No (Tick)</label>
                </div>
            </div>
            <div class="col">
                <label for="aadhaar">Aadhaar Number</label>
                <input type="number" id="aadhaar" placeholder="12 Digit Number">
            </div>
        </div>

        <div class="row">
            <div class="col col-small">
                <label for="caste">Caste</label>
                <input type="text" id="caste" placeholder="SC/ST/BC/OC">
            </div>
            <div class="col">
                <label for="subCaste">Sub Caste</label>
                <input type="text" id="subCaste">
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label for="fatherName">Father's Name <span class="required">*</span></label>
                <input type="text" id="fatherName" required>
            </div>
            <div class="col">
                <label for="motherName">Mother's Name <span class="required">*</span></label>
                <input type="text" id="motherName" required>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label for="occupation">Occupation</label>
                <input type="text" id="occupation">
            </div>
        </div>

        <div class="row">
            <div class="col col-full">
                <label for="address">Address for Communication <span class="required">*</span></label>
                <textarea id="address" placeholder="Full Address with Pin Code" required></textarea>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label for="email">Email ID</label>
                <input type="email" id="email">
            </div>
            <div class="col">
                <label for="mobileSelf">Mobile (Self)</label>
                <input type="number" id="mobileSelf">
            </div>
            <div class="col">
                <label for="mobileParent">Mobile (Parent)</label>
                <input type="number" id="mobileParent">
            </div>
        </div>

        <!-- SECTION 2: ACADEMIC QUALIFICATIONS -->
        <div class="section-header">Academic Qualifications</div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 20%;">Examination</th>
                        <th>Year<br>Passing</th>
                        <th>Board/Univ</th>
                        <th>Group</th>
                        <th>Agg %</th>
                        <th>Group %</th>
                        <th>EAMCET/<br>ECET Rank</th>
                        <th>Hall Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>EAMCET / ECET</strong></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                    </tr>
                    <tr>
                        <td>X Class / Equivalent</td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td>-</td>
                        <td>-</td>
                        <td><input type="text"></td>
                    </tr>
                    <tr>
                        <td>Intermediate / Equivalent</td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td>-</td>
                        <td><input type="text"></td>
                    </tr>
                    <tr>
                        <td>Diploma</td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td><input type="text"></td>
                        <td>-</td>
                        <td><input type="text"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- SECTION 3: CONTINUOUS EDUCATION -->
        <div class="section-header">Particulars of Continuous Education</div>
        <div class="row">
            <div class="col col-full">
                <label>6th Class to 10th (School & Place)</label>
                <input type="text" placeholder="Name of the School and Place">
            </div>
        </div>
        <div class="row">
            <div class="col col-full">
                <label>Intermediate / Diploma (College & Place)</label>
                <input type="text" placeholder="Name of the College and Place">
            </div>
        </div>

        <!-- SECTION 4: DECLARATIONS -->
        <div class="section-header">Declarations</div>

        <div style="margin-bottom: 20px;">
            <label>Declaration of the Candidate</label>
            <div class="declaration-text">
                I declare that all the above information is true and correct. I agree to abide by the rules and regulation of the Ideal Institute of Technology, Kakinada, University, and the State Government regarding the Admissions, Code of Conduct and Penalities. I assure that the decisions of the Management and Principal of the College in matters of my study, conduct and discipline are binding on me. I declare that I will not participate in any activity against the interest and discipline of the Institute, or indulge in Ragging, Eve teasing etc., failing which the Institute can issue T.C. to me. In case of breach of rules, code of conduct of ragging, I agree to obey and accept the disciplinary action or punishment without challenging the same.
                <div style="margin-top: 10px;">
                    <label class="radio-item">
                        <input type="checkbox" id="checkCandidate" required> 
                        I agree to the above declaration.
                    </label>
                </div>
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label>Declaration of the Parent / Guardian</label>
            <div class="declaration-text">
                I declare that the particulars given by my son/ daughter / ward are true and correct. If any information given above is proved false at a later date, I agree to forfeit admission given to him/her. I shall be responsible for the payment of all the fees and other charges due from him/her during his/ her study in the Institute. I shall take whole responsibility and compensate for any damages or losses caused by him/her. In case of breach of rules, code of conduct, Ragging, Eve teasing etc., I agree to obey and accept the disciplinary action or punishment given to him/her without challenge the same.
                <div style="margin-top: 10px;">
                    <label class="radio-item">
                        <input type="checkbox" id="checkParent" required> 
                        I agree to the above declaration.
                    </label>
                </div>
            </div>
        </div>

        <!-- SIGNATURES -->
        <div class="signature-section">
            <div class="sig-row">
                <div class="sig-block">
                    <div class="sig-inputs">
                        <input type="text" placeholder="Station">
                        <input type="date">
                    </div>
                    <div class="sig-line">Signature of the Candidate</div>
                </div>
                <div class="sig-block">
                    <div class="sig-inputs">
                        <input type="text" placeholder="Station">
                        <input type="date">
                    </div>
                    <div class="sig-line">Signature of the Parent / Guardian</div>
                </div>
            </div>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="actions">
            <button type="button" class="btn btn-reset" onclick="resetForm()">Reset Form</button>
            <button type="button" class="btn btn-primary" onclick="validateAndPrint()">Print Application</button>
            <button type="button"
    class="btn btn-download"
    onclick="window.location.href='uploads/Apply%20pdf/B%20Category%202023-24.pdf'">
    Download PDF
</button>
        </div>

    </form>
</div>

<div id="toast">Please fill in all required fields marked with *</div>

<script>
    function previewImage(event) {
        const reader = new FileReader();
        reader.onload = function(){
            const output = document.getElementById('photoPreview');
            output.src = reader.result;
            output.style.display = 'block';
            // Hide text overlay
            event.target.parentElement.querySelector('span').style.display = 'none';
        }
        reader.readAsDataURL(event.target.files[0]);
    }

    function validateAndPrint() {
        const form = document.getElementById('admissionForm');
        if (!form.checkValidity()) {
            showToast();
            form.reportValidity(); // Highlights missing fields
        } else {
            window.print();
        }
    }

    function resetForm() {
        if(confirm("Are you sure you want to clear all entered data?")) {
            document.getElementById('admissionForm').reset();
            // Reset photo area
            document.getElementById('photoPreview').style.display = 'none';
            document.querySelector('.photo-wrapper span').style.display = 'block';
        }
    }

    function showToast() {
        var x = document.getElementById("toast");
        x.className = "show";
        setTimeout(function(){ x.className = x.className.replace("show", ""); }, 3000);
    }
</script>

</body>
</html>

<?php
include __DIR__ . '/includes/footer.php';
?>