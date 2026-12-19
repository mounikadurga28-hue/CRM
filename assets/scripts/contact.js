function contactValidation(){
//    var name = document.getElementById("name").value;
    var name = $('#name').val();
    var email = $("#email").val();
    var phone = $("#phone").val();
    var subject = $('#subject').val();
    var message = $('#message').val();

    var nameRegex = /^[a-zA-Z ]{1,25}$/;
    var emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    var phoneRegex = /^[0-9]{10}$/;
    var messageRegex = /^[\s\S]{1,1000}$/;

    if(name == ''|| !nameRegex.test(name)  || email == '' || !emailRegex.test(email) || phone == '' || !phoneRegex.test(phone) || subject == '' || message == '' || !messageRegex.test(message) )
    {
        // alert("Not okay");
        if(name == ''){
            $('.name-error').text("Please enter your name");
        }else if (!nameRegex.length > 25) {
            $('.!nameRegex').text("Name should not exceed 25 characters");
        } 
        else{
            $('.name-error').text("");
        }
        if(email == ''){
            $('.email-error').text("Please enter your email");
        }else if(!emailRegex.test(email)){
            $('.email-error').text("Please enter your Valid email");
        }
        else{
            $('.email-error').text("");
        }
         if (phone == '') {
            $('.phone-error').text("Please enter your number");
        } else if (!phoneRegex.test(phone)) {
            $('.phone-error').text("Please enter exactly 10 digits");
        } else {
            $('.phone-error').text("");
        }
         if (subject == "") {
            $(".subject-error").text("Please select subject");
        }
        else {
            $(".subject-error").text("");
        }
        if (message == '') {
            $('.message-error').text("Please enter your message");
        }else if (message.trim().split(/\s+/).length > 150) {
            $('.message-error').text("Maximum 150 words only");
        }
        else{
            $('.message-error').text("");
            
        }

    }else{
       $.ajax({
            type: "POST",
            url: "controllers/contactController.php",
            data: {
                name: name,
                email: email,
                phone: phone,
                subject: subject,
                message: message
            },
            success: function(response) {
                if (response.trim() == 'success') {

                    $('#name, #email, #phone, #subject, #message').val('');

                    $('.success-message').text(
                        "Your request has been submitted successfully. Our team will contact you soon."
                    ).show().fadeOut(5000);

                } else {

                    $('.success-message').text("").hide();
                    alert("Something went wrong. Please try again.");

                }
            },
            error: function(xhr, status, error) {
                console.log(error);
            }
        });
    }
}

$("#name, #email, #phone").on("input", function () {

    let error = $(this).closest(".form-group").find(".error");

    if (this.id === "name" && this.value.length > 25) {
        this.value = this.value.substring(0, 25);
        error.text("Maximum 25 characters only");
    }
    else if (this.id === "phone") {
        this.value = this.value.replace(/\D/g, "").substring(0, 10);
        error.text("");
    }
     else if (this.id === "message") {
        if (this.value.length > 150) {
            this.value = this.value.substring(0, 150);
        }
        error.text("");
    }
    else {
        error.text("");
    }
});
$("#subject").on("change", function () {

    if ($(this).val() != "") {
        $(".subject-error").text("");
    }

});