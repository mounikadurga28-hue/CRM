
<?php
include "headers/header.php";
?>

<main class="contact-page">

    <section class="contact-container">

        <div class="contact-heading">
            <h1>Contact Us</h1>
            <p>Have a question? We'd love to hear from you.</p>
        </div>

 <div class="success-message" style="display:none;"></div>
        <div class="contact-form">

            <div class="form-group">
                <label for="name">Full Name</label>

                <input type="text"
                       id="name"
                       name="name"
                       placeholder="Enter your name">

                <small class="error name-error">
                    
                </small>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>

                <input type="email"
                       id="email"
                       name="email"
                       placeholder="Enter your email"
                       >

                <small class="error email-error">
                    
                </small>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>

                <input type="tel"
                       id="phone"
                       name="phone"
                       placeholder="+91XXXXXXXXXX"
                       >

                <small class="error phone-error">
                   
                </small>
            </div>

            <div class="form-group">
                <label for="subject">Subject</label>

                <select id="subject" name="subject">
                    <option value="">Select Subject</option>
                    <option value="General Enquiry"
                       >
                        General Enquiry
                    </option>
                    <option value="Support"
                       >
                        Support
                    </option>
                    <option value="Feedback"
                        >
                        Feedback
                    </option>
                    <option value="Other"
                        >
                        Other
                    </option>
                </select>

                <small class="error subject-error">
                    
                </small>
            </div>

            <div class="form-group">
                <label for="message">Your Message</label>

                <textarea id="message"
                          name="message"
                          rows="5"
                          placeholder="Write your message here..."></textarea>

                <small class="error message-error">
                   
                </small>
            </div>

            <button type="submit" class="submit-btn" onclick="contactValidation()">
                Send Message
            </button>

</div>

    </section>

</main>
<script src="assets/scripts/contact.js"
<?php include "headers/footer.php"; ?>
