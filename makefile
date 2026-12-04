git:
	git pull
	git add .
	git commit -m "$m" -m "$b"
	git push

g:
	git add .
	git commit -m "$m"

gg:
	git add . && git commit --amend --no-edit

