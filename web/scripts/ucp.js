function segment(id){
	if (document.getElementById(id).style.display=="none"){
		document.getElementById(id).style.display="inline";
		document.getElementById(id+"link").blur();
		document.getElementById(id+"link").style.color="#000000";
	}else{
		document.getElementById(id).style.display="none";
		document.getElementById(id+"link").blur();
		document.getElementById(id+"link").style.color="#898989";
	}
}

function imposeMaxLength(Object, MaxLen){
	if (Object.value.length <= MaxLen){
		document.getElementById('counter').innerHTML=MaxLen - Object.value.length;
		return true;
	}else{
		Object.value=Object.value.substr(0,MaxLen);
		return false;
	}
}