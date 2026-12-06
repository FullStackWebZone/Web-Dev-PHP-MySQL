function sayHello() {
    var name = document.getElementById("username").value;
    if (name != "") {
        document.getElementById("head").innerText = "Hello, " + name;
    }
}

function redColor() {
    var b1 = document.getElementById("box1");
    b1.style.backgroundColor = "red";
    b1.style.color = "white";
}

function blueColor() {
    var b2 = document.getElementById("box2");
    b2.style.backgroundColor = "blue";
    b2.style.color = "white";
}

function greenColor() {
    var b3 = document.getElementById("box3");
    b3.style.backgroundColor = "green";
    b3.style.color = "white";
}

function yellowColor() {
    var b4 = document.getElementById("box4");
    b4.style.backgroundColor = "yellow";
    b4.style.color = "black";
}