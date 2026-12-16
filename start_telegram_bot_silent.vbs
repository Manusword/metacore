Set WshShell = CreateObject("WScript.Shell")
WshShell.CurrentDirectory = "c:\xampp\htdocs\class\metalcore"
WshShell.Run "C:\xampp\php\php.exe index.php Ai_telegram worker_cli", 0, False
MsgBox "Metalcore Telegram AI Bot background me CHALU ho gaya hai!" & vbCrLf & vbCrLf & "Ab aap browser band karke bhi Telegram me photo bhej sakte hain." & vbCrLf & "Band karne ke liye stop_telegram_bot.bat chalayein.", 64, "Metalcore ERP Bot"
