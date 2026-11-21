function refresh_login(id){
	var submit=document.getElementById("submit");
	submit.disabled=true;
	submit.blur();
	submit.value="Bitte warten...";
	fetch("scripts/showlogin.php", {method: "POST", body: new URLSearchParams({lid: id})})
		.then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
		.then(show_login)
		.catch(function () { show_login("Fehler beim Laden, bitte versuche es nochmal."); });
}
function show_login(op){
	var submit=document.getElementById("submit");
	document.getElementById("loginid").innerHTML=op;
	submit.disabled=false;
	submit.value="Los!";
}
document.addEventListener("DOMContentLoaded", function(){
	document.getElementById("loginform").addEventListener("submit", function(e){
		e.preventDefault();
		refresh_login(document.getElementById("lid").value);
	});
	var num=new URLSearchParams(window.location.search).get("num");
	if (num){
		document.getElementById("lid").value=num;
		refresh_login(num);
	}
});
