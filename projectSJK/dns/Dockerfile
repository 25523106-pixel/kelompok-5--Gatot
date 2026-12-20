FROM ubuntu/bind9:latest

COPY named.conf.local /etc/bind/named.conf.local
COPY db.ppdb.local /etc/bind/db.ppdb.local

EXPOSE 53/udp 53/tcp
