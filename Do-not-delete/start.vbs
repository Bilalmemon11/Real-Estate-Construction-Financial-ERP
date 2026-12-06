' BuildLedger Pro — Desktop App Mode Silent Launcher (Auto-Stop on Close)
' 1. Starts Laravel server silently on 127.0.0.1:8000 (no black CMD window)
' 2. Ensures today's SQLite backup exists (--if-missing-today)
' 3. Opens BuildLedger Pro in a clean Edge/Chrome App Window (no URL bar / tabs)
' 4. Automatically stops the Laravel server and creates a post-session SQLite backup on close (X)

Option Explicit

Dim fso, shell, wmi
Set fso = CreateObject("Scripting.FileSystemObject")
Set shell = CreateObject("WScript.Shell")
Set wmi = GetObject("winmgmts:\\.\root\cimv2")

Dim scriptDir, appDir, appUrl, profileDir
scriptDir = fso.GetParentFolderName(WScript.ScriptFullName)
appDir = fso.GetParentFolderName(scriptDir)
appUrl = "http://127.0.0.1:8000"
profileDir = shell.ExpandEnvironmentStrings("%LOCALAPPDATA%") & "\BuildLedgerPro\AppProfile"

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

' 3. Start Laravel server silently if not already listening on port 8000
Dim startedServerByMe
startedServerByMe = False
If Not IsPortListening(8000) Then
    shell.Run """" & phpExe & """ artisan serve --host=127.0.0.1 --port=8000", 0, False
    startedServerByMe = True
End If

' 4. Wait until Laravel server is ready (max ~10 seconds)
Dim attempt
For attempt = 1 To 20
    If IsPortListening(8000) Then Exit For
    WScript.Sleep 500
Next

' 5. Find Edge or Chrome for clean Desktop App Window mode
Dim browserExe
browserExe = FindAppBrowser()

If browserExe <> "" Then
    EnsureFolderExists shell.ExpandEnvironmentStrings("%LOCALAPPDATA%") & "\BuildLedgerPro"
    EnsureFolderExists profileDir

    Dim launchCmd
    launchCmd = """" & browserExe & """ --app=" & appUrl & _
                " --user-data-dir=""" & profileDir & """" & _
                " --new-window --no-first-run --no-default-browser-check"

    ' Launch App Window and wait for its isolated profile processes to close
    shell.Run launchCmd, 1, True

    ' Wait until all child processes belonging to BuildLedgerPro\AppProfile exit
    Do While IsAppProfileRunning("BuildLedgerPro\AppProfile")
        WScript.Sleep 600
    Loop

    ' 6. Window was closed (X) -> auto-stop the Laravel server we started
    If startedServerByMe Then
        StopLaravelServer
    End If

    ' 7. Run a quick silent post-session SQLite backup so all new entries are safely saved
    shell.Run """" & phpExe & """ artisan db:backup --keep=30", 0, True
Else
    ' Fallback: if neither Edge nor Chrome is installed, open default browser
    shell.Run appUrl, 1, False
End If

' ---------------------------------------------------------
' Helper Functions
' ---------------------------------------------------------
Function FindAppBrowser()
    Dim candidates, path
    candidates = Array( _
        "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe", _
        "C:\Program Files\Microsoft\Edge\Application\msedge.exe", _
        "C:\Program Files\Google\Chrome\Application\chrome.exe", _
        "C:\Program Files (x86)\Google\Chrome\Application\chrome.exe", _
        shell.ExpandEnvironmentStrings("%LOCALAPPDATA%") & "\Google\Chrome\Application\chrome.exe" _
    )
    FindAppBrowser = ""
    For Each path In candidates
        If fso.FileExists(path) Then
            FindAppBrowser = path
            Exit Function
        End If
    Next
End Function

Sub EnsureFolderExists(folderPath)
    If Not fso.FolderExists(folderPath) Then
        fso.CreateFolder(folderPath)
    End If
End Sub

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

Function IsAppProfileRunning(profileMarker)
    Dim procs, proc
    IsAppProfileRunning = False
    On Error Resume Next
    Set procs = wmi.ExecQuery("SELECT CommandLine FROM Win32_Process WHERE Name = 'msedge.exe' OR Name = 'chrome.exe'")
    For Each proc In procs
        If Not IsNull(proc.CommandLine) Then
            If InStr(1, proc.CommandLine, profileMarker, vbTextCompare) > 0 Then
                IsAppProfileRunning = True
                Exit For
            End If
        End If
    Next
    On Error GoTo 0
End Function

Sub StopLaravelServer()
    Dim procs, proc
    On Error Resume Next
    ' Stop both the artisan serve wrapper and PHP's built-in 127.0.0.1:8000 router process
    Set procs = wmi.ExecQuery("SELECT ProcessId, CommandLine FROM Win32_Process WHERE Name = 'php.exe'")
    For Each proc In procs
        If Not IsNull(proc.CommandLine) Then
            If InStr(1, proc.CommandLine, "artisan serve", vbTextCompare) > 0 Or _
               InStr(1, proc.CommandLine, "127.0.0.1:8000", vbTextCompare) > 0 Then
                proc.Terminate
            End If
        End If
    Next
    On Error GoTo 0
End Sub
