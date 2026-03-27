<?php


$encryption_key = "gsss"; // Store securely

function decryptEmail($encryptedEmail) {
    return openssl_decrypt(base64_decode($encryptedEmail), "AES-256-CBC", "gsss", 0, substr(hash('sha256', "gsss"), 0, 16));
}


function encryptEmail($email) {
    return base64_encode(openssl_encrypt($email, "AES-256-CBC", "gsss", 0, substr(hash('sha256',"gsss"), 0, 16)));
}

?>
