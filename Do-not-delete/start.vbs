' BuildLedger Pro — Silent One-Click Launcher
' Starts Laravel Server + Nightly Backup Scheduler silently (no black CMD window)
' and opens BuildLedger Pro directly in the default web browser.

Option Explicit

Dim fso, shell, wmi
Set fso = CreateObject("Scripting.FileSystemObject")
Set shell = CreateObject("WScript.Shell")
Set wmi = GetObject("winmgmts:\\.\root\cimv2")

Dim scriptDir, appDir, appUrl
scriptDir = fso.GetParentFolderName(WScript.ScriptFullName)
appDir = fso.GetParentFolderName(scriptDir)
appUrl = "http://127.0.0.1:8000"

' 1. Locate PHP executable
Dim phpExe
phpExe = ""
If fso.FileExists("C:\xampp\php\php.exe") Then
    phpExe = "C:\xampp\php\php.exe"
ElseIf fso.FileExists("D:\xampp\php\php.exe") Then
    phpExe = "D:\xampp\php\php.exe"
Else
    phpExe = "php"
End If

shell.CurrentDirectory = appDir

' 2. Trigger daily backup check silently (creates backup if none exists today)
shell.Run """" & phpExe & """ artisan db:backup --if-missing-today", 0, False

' 3. Start Laravel server silently if not already running on port 8000
If Not IsProcessRunning("artisan serve") And Not IsPortListening(8000) Then
    shell.Run """" & phpExe & """ artisan serve --host=127.0.0.1 --port=8000", 0, False
End If

' 4. Start Laravel built-in scheduler silently (runs nightly 11:55 PM db:backup)
If Not IsProcessRunning("schedule:work") Then
    shell.Run """" & phpExe & """ artisan schedule:work", 0, False
End If

' 5. Wait briefly until server responds on port 8000 (max ~8 seconds)
Dim attempt
For attempt = 1 To 16
    If IsPortListening(8000) Then Exit For
    WScript.Sleep 500
Next

' 6. Open BuildLedger Pro in default browser
shell.Run appUrl, 1, False

' ---------------------------------------------------------
' Helper Functions
' ---------------------------------------------------------
Function IsProcessRunning(cmdSnippet)
    Dim procs, proc
    IsProcessRunning = False
    On Error Resume Next
    Set procs = wmi.ExecQuery("SELECT CommandLine FROM Win32_Process WHERE Name = 'php.exe'")
    For Each proc In procs
        If Not IsNull(proc.CommandLine) Then
            If InStr(1, proc.CommandLine, cmdSnippet, vbTextCompare) > 0 Then
                IsProcessRunning = True
                Exit For
            End If
        End If
    Next
    On Error GoTo 0
End Function

Function IsPortListening(portNum)
    Dim http
    IsPortListening = False
    On Error Resume Next
    Set http = CreateObject("MSXML2.ServerXMLHTTP.6.0")
    If Err.Number <> 0 Then
        Err.Clear
        Set http = CreateObject("WinHttp.WinHttpRequest.5.1")
    End If
    http.SetTimeouts 400, 400, 400, 400
    http.Open "GET", "http://127.0.0.1:" & portNum & "/up", False
    http.Send
    If Err.Number = 0 And http.Status >= 200 And http.Status < 500 Then
        IsPortListening = True
    End If
    On Error GoTo 0
End Function
