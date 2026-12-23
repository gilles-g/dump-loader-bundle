Output "demo/var/record/cli.gif"

Set Shell "bash"
Set FontSize 15
Set Width 1100
Set Height 640
Set Padding 18
Set TypingSpeed 45ms
Set Theme "Builtin Dark"

Hide
Type "docker exec -it -w /var/www/dump-loader/demo dump-loader-demo bash" Enter
Sleep 1.5s
Type "export PS1='\[\e[36m\]demo\[\e[0m\] $ ' && clear" Enter
Sleep 500ms
Show

Type "bin/console dump-loader:load" Sleep 400ms Enter
Sleep 2s
Down Sleep 600ms Up Sleep 600ms Enter
Sleep 1.5s
Down Sleep 400ms Down Sleep 500ms Space Sleep 900ms Enter
Sleep 1.5s
Down Sleep 700ms Enter
Sleep 24s
Sleep 3s
