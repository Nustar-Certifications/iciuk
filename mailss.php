<?php
require_once __DIR__ . '/admin/system/env.php';

if(isset($_POST['contact'])){
    $Subject = 'Contact Us'; 
    $ToEmail = env('MAIL_TO', 'webdesignfivedesign@gmail.com');
    $me=$_POST['name'];
    $mailheader = "MIME-Version: 1.0" . "\r\n";
    $mailheader .= "Content-type:text/html;charset=UTF-8"."\r\n";
    $mailheader .='From : '.$_POST['email'].'\r\n'; 
    $MESSAGE_BODY= "";
    $MESSAGE_BODY .= "Name :- ".$_POST["name"]."<br>"; 
    $MESSAGE_BODY .= "Contact Person :- ".$_POST["phone"]."<br>";
    $MESSAGE_BODY .= "Email :- ".$_POST["email"]."<br>";
    $MESSAGE_BODY .= "Mobile No. :- ".$_POST["mobile"]."<br>"; 
    $MESSAGE_BODY .= "Registered Address :- ".$_POST["address"]."<br>";   
    $MESSAGE_BODY .= "Describe your requirement  :- ".$_POST["requirment"]."<br>"; 
    $MESSAGE_BODY .= "Number of Employees  :- ".$_POST["numberofemployees"]."<br>"; 
    $MESSAGE_BODY .= "Query  :- ".$_POST["query"]."<br>"; 
    
    $secretKey = env('RECAPTCHA_SECRET_KEY', '');
    $responseKey = $_POST['g-recaptcha-response'];
    $url= "https://www.google.com/recaptcha/api/siteverify?secret=$secretKey&response=$responseKey";
    $response= file_get_contents($url);
    $response= json_decode($response);

    if($response->success)
    {
 if(mail($ToEmail, $Subject, $MESSAGE_BODY, $mailheader)){ 
        echo "<script> alert(' Thank you " .$me. " your message was sent '); </script>";
        echo "<script> window.location.href='contact_us.html'; </script>";
    }else{
        echo "<script> alert('Mail Not send'); </script>";
        echo "<script> window.location.href='contact_us.html'; </script>";
    }
    }else{
        echo "<script> alert('Verification Failed'); </script>";
        echo "<script> window.location.href='contact_us.html'; </script>";
    }




   
}
?>