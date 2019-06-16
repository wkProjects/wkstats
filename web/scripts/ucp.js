function segment(id){
	if ($(id).style.display=="none"){
		$(id).style.display="inline";
		$(id+"link").blur();
		$(id+"link").style.color="#000000";
	}else{
		$(id).style.display="none";
		$(id+"link").blur();
		$(id+"link").style.color="#898989";
	}
}

function imposeMaxLength(Object, MaxLen){
	if (Object.value.length <= MaxLen){
		$('counter').innerHTML=MaxLen - Object.value.length;
		return true;
	}else{
		Object.value=Object.value.substr(0,MaxLen);
		return false;
	}
}