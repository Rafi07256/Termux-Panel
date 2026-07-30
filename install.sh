#!/bin/bash
clear
echo "🚀 Installing Termux Web Server..."
sleep 2

# ১. প্যাকেজ ইনস্টল (php-apache সহ)
pkg update -y
pkg install apache2 mariadb php php-apache phpmyadmin cloudflared wget -y

# ২. ফোল্ডার সেটআপ
termux-setup-storage
mkdir -p ~/storage/shared/MyServer/htdocs
rm -rf $PREFIX/share/apache2/default-site/htdocs
ln -s ~/storage/shared/MyServer/htdocs $PREFIX/share/apache2/default-site/htdocs

# ৩. phpMyAdmin কপি করা (কোনো পারমিশন এরর ছাড়া)
cp -rL $PREFIX/share/phpmyadmin ~/storage/shared/MyServer/htdocs/

# ৪. PHP এরর ফিক্স ও Apache কনফিগারেশন
echo "error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT" > $PREFIX/lib/php.ini
echo "display_errors = Off" >> $PREFIX/lib/php.ini

# ServerName ওয়ার্নিং ফিক্স
echo "ServerName localhost" >> $PREFIX/etc/apache2/httpd.conf

# Apache-তে PHP সাপোর্ট অ্যাড করা
sed -i 's/DirectoryIndex index.html/DirectoryIndex index.php index.html/g' $PREFIX/etc/apache2/httpd.conf
grep -q "libphp.so" $PREFIX/etc/apache2/httpd.conf || echo -e "LoadModule php_module libexec/apache2/libphp.so\n<FilesMatch \\.php$>\nSetHandler application/x-httpd-php\n</FilesMatch>" >> $PREFIX/etc/apache2/httpd.conf

# ৫. আপনার গিটহাব থেকে ফাইল ডাউনলোড
wget -q -O ~/storage/shared/MyServer/htdocs/cpanel.php "https://raw.githubusercontent.com/Rafi07256/Termux-Panel/main/cpanel.php"
wget -q -O ~/storage/shared/MyServer/htdocs/filemanager.php "https://raw.githubusercontent.com/Rafi07256/Termux-Panel/main/filemanager.php"

# ৬. স্টার্ট ও স্টপ স্ক্রিপ্ট বানানো
echo -e "#!/bin/bash\napachectl start\nmysqld_safe > /dev/null 2>&1 &\nnohup cloudflared tunnel --url http://localhost:8080 > ~/cf.log 2>&1 &\nsleep 2\necho '✅ Server Started!'" > ~/storage/shared/MyServer/c.sh
echo -e "#!/bin/bash\napachectl stop\npkill mysqld\npkill cloudflared\necho '✅ Server Stopped!'" > ~/storage/shared/MyServer/q.sh

echo "🎉 Install Done! Go to MyServer folder and run 'bash c.sh'"
