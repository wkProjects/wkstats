(function(){
    if(parent.secondTryCounted != 1){
        var s = document.createElement('script');
        s.type = 'text/javascript';
        s.async = true;
        s.referrerPolicy = 'no-referrer-when-downgrade';
        s.src = 'https://wkstats.de/__count.php?no-referrer';
        var x = document.getElementsByTagName('script')[0];
        x.parentNode.insertBefore(s, x);
        parent.secondTryCounted = 1;
    }
})();
