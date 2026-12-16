
(() => {
    'use strict';
    const cards = [...document.querySelectorAll('[data-solaris-map][data-map-key]')];
    if (!cards.length) return;
    const position = {lat:43.192368,lng:3.094156};
    const palette = child => [
        {elementType:'geometry',stylers:[{color:child?'#fff3dc':'#f3e7cf'}]},
        {elementType:'labels.text.fill',stylers:[{color:child?'#25183f':'#542b20'}]},
        {elementType:'labels.text.stroke',stylers:[{color:child?'#fffaf0':'#fcf8ed'}]},
        {featureType:'water',elementType:'geometry',stylers:[{color:child?'#b8dff7':'#b8cbd0'}]},
        {featureType:'landscape.natural',elementType:'geometry',stylers:[{color:child?'#dcecc7':'#dedfc4'}]},
        {featureType:'poi.park',elementType:'geometry',stylers:[{color:child?'#bde6d1':'#d0dbb7'}]},
        {featureType:'road',elementType:'geometry.fill',stylers:[{color:child?'#ffffff':'#fffaf0'}]},
        {featureType:'road',elementType:'geometry.stroke',stylers:[{color:child?'#d3c4eb':'#d5c3a2'}]},
        {featureType:'road.highway',elementType:'geometry.fill',stylers:[{color:child?'#ffda79':'#e9bd7a'}]},
        {featureType:'administrative',elementType:'geometry.stroke',stylers:[{color:child?'#ad9bc9':'#c6ad90'}]},
        {featureType:'poi.business',elementType:'labels',stylers:[{visibility:'off'}]}
    ];
    let failed = false;
    function fallback(){
        failed = true;
        cards.forEach(card=>{
            const target=card.querySelector('.sm-custom-map'), frame=card.querySelector('iframe');
            if(target){target.hidden=true;target.removeAttribute('data-ready');}
            if(frame)frame.hidden=false;
        });
    }
    const previousFailure=window.gm_authFailure;
    window.gm_authFailure=()=>{fallback();if(typeof previousFailure==='function')previousFailure();};
    function initialize(){
        if(failed)return;
        cards.forEach(card=>{
            const target=card.querySelector('.sm-custom-map'),frame=card.querySelector('iframe');
            if(!target||!frame)return;
            const child=card.classList.contains('solaris-map--child');
            try {
                target.hidden=false;
                const map=new google.maps.Map(target,{center:position,zoom:13,mapTypeId:'roadmap',styles:palette(child),gestureHandling:'cooperative',streetViewControl:false,mapTypeControl:false,fullscreenControl:true,zoomControl:true,clickableIcons:false});
                new google.maps.Marker({position,map,title:'Emplacement envisagé de Solaris',icon:{path:google.maps.SymbolPath.CIRCLE,scale:10,fillColor:child?'#FFDA50':'#BB5A39',fillOpacity:1,strokeColor:child?'#25183F':'#542B20',strokeWeight:3}});
                google.maps.event.addListenerOnce(map,'tilesloaded',()=>{if(failed)return;target.dataset.ready='true';frame.hidden=true;});
                setTimeout(()=>{if(!target.hasAttribute('data-ready')){target.hidden=true;frame.hidden=false;}},12000);
            } catch { target.hidden=true;frame.hidden=false; }
        });
    }
    const load=()=>{
        if(window.google?.maps?.Map){initialize();return;}
        window.solarisInitMaps=initialize;
        const script=document.createElement('script');
        const url=new URL('https://maps.googleapis.com/maps/api/js');
        url.search=new URLSearchParams({key:cards[0].dataset.mapKey,callback:'solarisInitMaps',loading:'async',language:'fr',region:'FR'}).toString();
        script.src=url;script.async=true;script.onerror=fallback;document.head.append(script);
    };
    if('IntersectionObserver' in window){
        const observer=new IntersectionObserver(entries=>{if(entries.some(e=>e.isIntersecting)){observer.disconnect();load();}},{rootMargin:'200px'});
        cards.forEach(card=>observer.observe(card));
    }else load();
})();
