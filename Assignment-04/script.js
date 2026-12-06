$(document).ready(function() {

    // show and hide password
    $("#toggleBtn").click(function() {
        var passField = $("#userPass");
        if (passField.attr("type") == "password") {
            passField.attr("type", "text");
            $(this).text("Hide");
        } else {
            passField.attr("type", "password");
            $(this).text("Show");
        }
    });

    // check form on submit
    $("#myForm").submit(function(e) {
        e.preventDefault();

        var name = $("#userName").val().trim();
        var email = $("#userEmail").val().trim();
        var phone = $("#userPhone").val().trim();
        var pass = $("#userPass").val();

        var error = validateForm(name, email, phone, pass);

        if (error != "") {
            showMessage(error, "error");
        } else {
            showMessage("Form submitted successfully!", "success");
            $("#myForm")[0].reset();
            $("#userPass").attr("type", "password");
            $("#toggleBtn").text("Show");
        }
    });

});

// function to check all fields
function validateForm(name, email, phone, pass) {
    if (name == "" || email == "" || phone == "" || pass == "") {
        return "All fields are required.";
    }

    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
        return "Please enter a valid email address.";
    }

    var phonePattern = /^[0-9]{10}$/;
    if (!phonePattern.test(phone)) {
        return "Phone number must be exactly 10 digits.";
    }

    if (pass.length < 8) {
        return "Password must be at least 8 characters long.";
    }

    if (!/[A-Z]/.test(pass) || !/[a-z]/.test(pass) || !/[0-9]/.test(pass)) {
        return "Password must have uppercase, lowercase, and a number.";
    }

    return "";
}

// function to show red or green message box
function showMessage(text, type) {
    var box = $("#msgBox");
    box.removeClass("error-box success-box");

    if (type == "error") {
        box.addClass("error-box");
    } else {
        box.addClass("success-box");
    }

    box.text(text).show();
}