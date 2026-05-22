(: Lister tous les membres du club :)
for $m in doc("club.xml")//membre
return concat($m/nom, ' ', $m/prenom)

(: Lister les concours avec leur date :)
for $c in doc("club.xml")//concours
return concat($c/titre, ' - ', $c/date)