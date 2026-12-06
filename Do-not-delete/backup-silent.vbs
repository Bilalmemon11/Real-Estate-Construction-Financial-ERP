' BuildLedger Pro — Silent Nightly SQLite Backup Runner
' Invoked by Windows Task Scheduler at 11:55 PM daily (zero CMD window flash)

Option Explicit

Dim fso, shell, scriptDir, appDir, phpExe
Set fso = CreateObject("Scripting.FileSystemObject")
Set shell = CreateObject("WScript.Shell")

scriptDir = fso.GetParentFolderName(WScript.ScriptFullName)
appDir = fso.GetParentFolderName(scriptDir)

phpExe = ""
If fso.FileExists("C:\xampp\php\php.exe") Then
    phpExe = "C:\xampp\php\php.exe"
ElseIf fso.FileExists("D:\xampp\php\php.exe") Then
    phpExe = "D:\xampp\php\php.exe"
Else
    phpExe = "php"
End If

shell.CurrentDirectory = appDir
shell.Run """" & phpExe & """ artisan db:backup --keep=30", 0, True
