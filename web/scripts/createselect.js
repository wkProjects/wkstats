function createselect(min,max,selected,monate){
	if (monate==true){
		var Monat = new Array("Januar", "Februar", "M&auml;rz", "April", "Mai", "Juni", "Juli", "August", "September", "Oktober", "November", "Dezember");
		for (i=min;i<=max;i++){
			var is_selected=(selected!="" && i==selected)?" selected='selected'":"";
			document.write("<option value='"+i+"' "+is_selected+">"+Monat[i-1]+"<\/option>");
		}
	}else{
		for (i=min;i<=max;i++){
			val=(i<10)?'0'+i:i;
			var is_selected=(selected!="" && i==selected)?" selected='selected'":"";
			document.write("<option value='"+i+"' "+is_selected+">"+val+"<\/option>");
		}
	}
}