#!/bin/bash

#docker run -v docker start mysql
# docker run --name ams-mysql -e MYSQL_ROOT_PASSWORD=my_crazy_super_secret_root_password -e MYSQL_DATABASE=ams -e MYSQL_USER=ams -e MYSQL_PASSWORD=whateverdood -d mysql
docker run -d ams-mysql
#docker run -d -v ~/Documents/amsyhead/ams/:/var/www/html -p $(boot2docker ip)::80   --link ams-mysql:mysql --name=ams ams
docker run --link ams-mysql:mysql -d -p 40000:80 --name=ams -v ~/Documents/amsyhead/ams/:/var/www/html \
-v ~/Documents/amsyhead/ams-storage:/var/lib/ams --env-file docker.env ams-test
