(function(){
const tabs=[...document.querySelectorAll('.anniversaires-selecteur [role=tab]')];
function selectTab(tab){tabs.forEach(t=>{const selected=t===tab;t.setAttribute('aria-selected',String(selected));t.tabIndex=selected?0:-1;document.getElementById(t.getAttribute('aria-controls')).hidden=!selected;});}
tabs.forEach((tab,i)=>{tab.addEventListener('click',()=>selectTab(tab));tab.addEventListener('keydown',e=>{let j;if(e.key==='ArrowRight'||e.key==='ArrowDown')j=(i+1)%tabs.length;if(e.key==='ArrowLeft'||e.key==='ArrowUp')j=(i+tabs.length-1)%tabs.length;if(e.key==='Home')j=0;if(e.key==='End')j=tabs.length-1;if(j!==undefined){e.preventDefault();selectTab(tabs[j]);tabs[j].focus();}});});
document.querySelectorAll('.thumbs button').forEach(button=>button.addEventListener('click',()=>{const gallery=button.closest('.gallery');gallery.querySelector('.main-photo').src='assets/photos/'+button.dataset.image;gallery.querySelector('.main-photo').alt=button.getAttribute('aria-label');gallery.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));}));

function fromHash(){var id=location.hash.slice(1);var tab=tabs.find(function(t){return t.getAttribute('aria-controls')===id;});selectTab(tab||tabs[0]);}
fromHash();window.addEventListener('hashchange',fromHash);
})();
