
document.addEventListener('DOMContentLoaded', function() {
    console.log("frontend.js loaded successfully"); // Debugging log
    const closeButton = document.querySelector('.close-button');
    const donationBar = document.querySelector('.my-donation-bar');

    if (closeButton && donationBar) {
        console.log("Close button and donation bar found"); // Debugging log
        closeButton.addEventListener('click', function() {
            console.log("Close button clicked"); // Debugging log
            donationBar.style.display = 'none';
        });
    } else {
        console.log("Close button or donation bar not found"); // Debugging log
    }
});
