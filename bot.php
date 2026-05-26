<?php
// --- الإعدادات الأساسية ---
$botToken = "8823850475:AAFIAg8LTofJIl8tGJrkjZ4I_YUZECHsvvk"; // التوكن بتاعك
$adminId  = "7420814185";                                 // الآيدي بتاعك يا عمر

// ملفات حفظ الحالة المؤقتة على السيرفر
$stepFile = "step.txt";
$groupFile = "group_target.txt";

// استقبال بيانات تليجرام
$content = file_get_contents("php://input");
$update  = json_decode($content, true);

if ($update) {
    // التأكد من وجود رسالة نصية أو ملف
    $message = isset($update["message"]) ? $update["message"] : null;
    if (!$message) exit;

    $chatId = $message["chat"]["id"];
    $text   = isset($message["text"]) ? trim($message["text"]) : "";

    // الحماية: البوت ميردش غير عليك أنت بس كمالك
    if ($chatId != $adminId) {
        sendMessage($chatId, "❌ عذراً، هذا البوت خاص بالمطور Omar Rakha فقط.", $botToken);
        exit;
    }

    // أمر البدء أو إعادة التصفير
    if ($text == "/start" || $text == "تصفير") {
        file_put_contents($stepFile, "wait_group");
        sendMessage($chatId, "مرحباً بك يا غالي بالبوت الخاص بك 🚀\n\n🔹 الخطوة 1: أرسل الآن رابط الجروب أو معرف الجروب (User Name) الذي تريد النشر فيه:", $botToken);
        exit;
    }

    // قراءة الخطوة الحالية
    $currentStep = file_exists($stepFile) ? file_get_contents($stepFile) : "";

    // --- الخطوة 1: استقبال رابط أو آيدي الجروب ---
    if ($currentStep == "wait_group") {
        if (!empty($text)) {
            // تنظيف الرابط ليصبح معرف جاهز لإرسال تليجرام
            $groupTarget = str_replace(["https://t.me/", "http://t.me/"], "@", $text);
            file_put_contents($groupFile, $groupTarget);
            
            // نقل الخطوة للمرحلة القادمة
            file_put_contents($stepFile, "wait_file");
            sendMessage($chatId, "✅ تم حفظ الجروب المستهدف.\n\n🔹 الخطوة 2: أرسل الآن ملف الـ (.txt) الذي يحتوي على الأرقام أو النصوص التي تريد نشرها:", $botToken);
        } else {
            sendMessage($chatId, "⚠️ يرجى إرسال رابط الجروب بشكل نصي صحيح.", $botToken);
        }
        exit;
    }

    // --- الخطوة 2: استقبال ملف الـ txt وبدء النشر فورا ---
    if ($currentStep == "wait_file") {
        if (isset($message["document"])) {
            $document = $message["document"];
            $fileName = $document["file_name"];
            
            // التأكد إن الملف امتداده txt
            if (pathinfo($fileName, PATHINFO_EXTENSION) == "txt") {
                $fileId = $document["file_id"];
                
                // تحميل الملف من سيرفرات تليجرام
                $getFile = json_decode(file_get_contents("https://api.telegram.org/bot$botToken/getFile?file_id=$fileId"), true);
                $filePath = $getFile["result"]["file_path"];
                $fileContent = file_get_contents("https://api.telegram.org/file/bot$botToken/$filePath");
                
                // قراءة الأرقام/السطور من الملف
                $lines = explode("\n", str_replace("\r", "", $fileContent));
                $lines = array_filter(array_map('trim', $lines)); // تنظيف الفراغات والسطور الفاضية

                if (empty($lines)) {
                    sendMessage($chatId, "❌ الملف فارغ! من فضلك أرسل ملف يحتوي على بيانات.", $botToken);
                    exit;
                }

                $groupTarget = file_get_contents($groupFile);
                sendMessage($chatId, "⏳ تم استلام الملف بنجاح ويحتوي على (" . count($lines) . ") سطر.\nجاري بدء النشر في الجروب: $groupTarget الآن...", $botToken);

                // تصفير الخطوة عشان ميحصلش تكرار عشوائي لو بعت حاجة تانية
                file_put_contents($stepFile, "done");

                $successCount = 0;
                foreach ($lines as $line) {
                    // إرسال السطر داخل الجروب المحدد
                    $send = sendMessage($groupTarget, $line, $botToken);
                    
                    if ($send) {
                        $successCount++;
                    }
                    
                    // تأخير 3 ثواني بين كل رسالة ورسالة عشان حماية الجروب والبوت من الحظر
                    sleep(3); 
                }

                sendMessage($chatId, "✅ تم الانتهاء بنجاح يا صاحبي!\nتم نشر ($successCount) سطر في الجروب بنجاح.\n\nللبدء من جديد أرسل /start", $botToken);

            } else {
                sendMessage($chatId, "❌ خطأ: يرجى إرسال ملف بصيغة .txt فقط!", $botToken);
            }
        } else {
            sendMessage($chatId, "⚠️ من فضلك قم برفع وإرسال ملف نصي (.txt)، وليس نصاً عادياً.", $botToken);
        }
        exit;
    }
}

// --- دالة إرسال الرسائل الأساسية ---
function sendMessage($chatId, $text, $botToken) {
    $url = "https://api.telegram.org/bot" . $botToken . "/sendMessage";
    $postFields = [
        'chat_id' => $chatId,
        'text'    => $text
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($ch);
    curl_close($ch);
    
    return $result;
}
?>
