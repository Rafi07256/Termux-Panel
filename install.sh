#!/bin/bash
clear
echo "🚀 Installing Termux Web Server..."
sleep 2

# ১. প্যাকেজ ইনস্টল
pkg update -y
pkg install apache2 mariadb php phpmyadmin cloudflared wget -y

# ২. ফোল্ডার সেটআপ
termux-setup-storage
mkdir -p ~/storage/shared/MyServer/htdocs
rm -rf $PREFIX/share/apache2/default-site/htdocs
ln -s ~/storage/shared/MyServer/htdocs $PREFIX/share/apache2/default-site/htdocs
ln -sf $PREFIX/share/phpmyadmin ~/storage/shared/MyServer/htdocs/phpmyadmin

# PHP এরর ফিক্স
echo "error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT" > $PREFIX/lib/php.ini
echo "display_errors = Off" >> $PREFIX/lib/php.ini

# ৩. আপনার গিটহাব থেকে ফাইল ডাউনলোড (এখানে আপনার আসল গিটহাব লিংক দেবেন)
wget -q -O ~/storage/shared/MyServer/htdocs/cpanel.php "https://raw.githubusercontent.com/Rafi07256/Termux-Panel/main/cpanel.php"
wget -q -O ~/storage/shared/MyServer/htdocs/filemanager.php "https://raw.githubusercontent.com/Rafi07256/Termux-Panel/main/filemanager.php"

# ৪. স্টার্ট ও স্টপ স্ক্রিপ্ট বানানো
echo -e "#!/bin/bash\napachectl start\nmysqld_safe > /dev/null 2>&1 &\nnohup cloudflared tunnel --url http://localhost:8080 > ~/cf.log 2>&1 &\necho '✅ Server Started!'" > ~/storage/shared/MyServer/c.sh
echo -e "#!/bin/bash\napachectl stop\npkill mysqld\npkill cloudflared\necho '✅ Server Stopped!'" > ~/storage/shared/MyServer/q.sh

echo "🎉 Install Done! Go to MyServer folder and run 'bash c.sh'"
