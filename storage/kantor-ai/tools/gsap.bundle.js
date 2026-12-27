/* Kantor AI Offline GSAP v3 + 2D/3D Studio Motion, Camera2D & Micro-SFX Bundle (Auto-generated) */

/* --- gsap.min.js --- */
/*!
 * GSAP 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(t,e){"object"==typeof exports&&"undefined"!=typeof module?e(exports):"function"==typeof define&&define.amd?define(["exports"],e):e((t=t||self).window=t.window||{})}(this,function(e){"use strict";function _inheritsLoose(t,e){t.prototype=Object.create(e.prototype),(t.prototype.constructor=t).__proto__=e}function _assertThisInitialized(t){if(void 0===t)throw new ReferenceError("this hasn't been initialised - super() hasn't been called");return t}function r(t){return"string"==typeof t}function s(t){return"function"==typeof t}function t(t){return"number"==typeof t}function u(t){return void 0===t}function v(t){return"object"==typeof t}function w(t){return!1!==t}function x(){return"undefined"!=typeof window}function y(t){return s(t)||r(t)}function R(t){return(i=bt(t,ht))&&Fe}function S(t,e){return console.warn("Invalid property",t,"set to",e,"Missing plugin? gsap.registerPlugin()")}function T(t,e){return!e&&console.warn(t)}function U(t,e){return t&&(ht[t]=e)&&i&&(i[t]=e)||ht}function V(){return 0}function ga(t){var e,r,i=t[0];if(v(i)||s(i)||(t=[t]),!(e=(i._gsap||{}).harness)){for(r=yt.length;r--&&!yt[r].targetTest(i););e=yt[r]}for(r=t.length;r--;)t[r]&&(t[r]._gsap||(t[r]._gsap=new qt(t[r],e)))||t.splice(r,1);return t}function ha(t){return t._gsap||ga(Pt(t))[0]._gsap}function ia(t,e,r){return(r=t[e])&&s(r)?t[e]():u(r)&&t.getAttribute&&t.getAttribute(e)||r}function ja(t,e){return(t=t.split(",")).forEach(e)||t}function ka(t){return Math.round(1e5*t)/1e5||0}function la(t){return Math.round(1e7*t)/1e7||0}function ma(t,e){var r=e.charAt(0),i=parseFloat(e.substr(2));return t=parseFloat(t),"+"===r?t+i:"-"===r?t-i:"*"===r?t*i:t/i}function na(t,e){for(var r=e.length,i=0;t.indexOf(e[i])<0&&++i<r;);return i<r}function oa(){var t,e,r=pt.length,i=pt.slice(0);for(_t={},t=pt.length=0;t<r;t++)(e=i[t])&&e._lazy&&(e.render(e._lazy[0],e._lazy[1],!0)._lazy=0)}function pa(t){return!!(t._initted||t._startAt||t.add)}function qa(t,e,r,i){pt.length&&!L&&oa(),t.render(e,r,i||!!(L&&e<0&&pa(t))),pt.length&&!L&&oa()}function ra(t){var e=parseFloat(t);return(e||0===e)&&(t+"").match(ot).length<2?e:r(t)?t.trim():t}function sa(t){return t}function ta(t,e){for(var r in e)r in t||(t[r]=e[r]);return t}function wa(t,e){for(var r in e)"__proto__"!==r&&"constructor"!==r&&"prototype"!==r&&(t[r]=v(e[r])?wa(t[r]||(t[r]={}),e[r]):e[r]);return t}function xa(t,e){var r,i={};for(r in t)r in e||(i[r]=t[r]);return i}function ya(t){var e=t.parent||I,r=t.keyframes?function _setKeyframeDefaults(i){return function(t,e){for(var r in e)r in t||"duration"===r&&i||"ease"===r||(t[r]=e[r])}}(K(t.keyframes)):ta;if(w(t.inherit))for(;e;)r(t,e.vars.defaults),e=e.parent||e._dp;return t}function Aa(t,e,r,i,n){void 0===r&&(r="_first"),void 0===i&&(i="_last");var a,s=t[i];if(n)for(a=e[n];s&&s[n]>a;)s=s._prev;return s?(e._next=s._next,s._next=e):(e._next=t[r],t[r]=e),e._next?e._next._prev=e:t[i]=e,e._prev=s,e.parent=e._dp=t,e}function Ba(t,e,r,i){void 0===r&&(r="_first"),void 0===i&&(i="_last");var n=e._prev,a=e._next;n?n._next=a:t[r]===e&&(t[r]=a),a?a._prev=n:t[i]===e&&(t[i]=n),e._next=e._prev=e.parent=null}function Ca(t,e){t.parent&&(!e||t.parent.autoRemoveChildren)&&t.parent.remove&&t.parent.remove(t),t._act=0}function Da(t,e){if(t&&(!e||e._end>t._dur||e._start<0))for(var r=t;r;)r._dirty=1,r=r.parent;return t}function Fa(t,e,r,i){return t._startAt&&(L?t._startAt.revert(ft):t.vars.immediateRender&&!t.vars.autoRevert||t._startAt.render(e,!0,i))}function Ha(t){return t._repeat?wt(t._tTime,t=t.duration()+t._rDelay)*t:0}function Ja(t,e){return(t-e._start)*e._ts+(0<=e._ts?0:e._dirty?e.totalDuration():e._tDur)}function Ka(t){return t._end=la(t._start+(t._tDur/Math.abs(t._ts||t._rts||X)||0))}function La(t,e){var r=t._dp;return r&&r.smoothChildTiming&&t._ts&&(t._start=la(r._time-(0<t._ts?e/t._ts:((t._dirty?t.totalDuration():t._tDur)-e)/-t._ts)),Ka(t),r._dirty||Da(r,t)),t}function Ma(t,e){var r;if((e._time||!e._dur&&e._initted||e._start<t._time&&(e._dur||!e.add))&&(r=Ja(t.rawTime(),e),(!e._dur||Mt(0,e.totalDuration(),r)-e._tTime>X)&&e.render(r,!0)),Da(t,e)._dp&&t._initted&&t._time>=t._dur&&t._ts){if(t._dur<t.duration())for(r=t;r._dp;)0<=r.rawTime()&&r.totalTime(r._tTime),r=r._dp;t._zTime=-X}}function Na(e,r,i,n){return r.parent&&Ca(r),r._start=la((t(i)?i:!i&&xt(r)&&(!e._last||e._last._start>=e._time)?e._last?e._last._start:e._time:i||e!==I?Ot(e,i,r):e._time)+r._delay),r._end=la(r._start+(r.totalDuration()/Math.abs(r.timeScale())||0)),Aa(e,r,"_first","_last",e._sort?"_start":0),xt(r)||(e._recent=r),n||Ma(e,r),e._ts<0&&La(e,e._tTime),e}function Oa(t,e){return(ht.ScrollTrigger||S("scrollTrigger",e))&&ht.ScrollTrigger.create(e,t)}function Pa(t,e,r,i,n){return $t(t,e,n),t._initted?!r&&t._pt&&!L&&(t._dur&&!1!==t.vars.lazy||!t._dur&&t.vars.lazy)&&f!==Lt.frame?(pt.push(t),t._lazy=[n,i],1):void 0:1}function Ua(t,e,r,i){var n=t._repeat,a=la(e)||0,s=t._tTime/t._tDur;return s&&!i&&(t._time*=a/t._dur),t._dur=a,t._tDur=n?n<0?1e10:la(a*(n+1)+t._rDelay*n):a,0<s&&!i&&La(t,t._tTime=t._tDur*s),t.parent&&Ka(t),r||Da(t.parent,t),t}function Va(t){return t instanceof Gt?Da(t):Ua(t,t._dur)}function Ya(e,r,i){var n,a,s=t(r[1]),o=(s?2:1)+(e<2?0:1),u=r[o];if(s&&(u.duration=r[1]),u.parent=i,e){for(n=u,a=i;a&&!("immediateRender"in n);)n=a.vars.defaults||{},a=w(a.vars.inherit)&&a.parent;u.immediateRender=w(n.immediateRender),e<2?u.runBackwards=1:u.startAt=r[o-1]}return new te(r[0],u,r[1+o])}function Za(t,e){return t||0===t?e(t):e}function _a(t,e){return r(t)&&(e=ut.exec(t))?e[1]:""}function cb(t,e){return t&&v(t)&&"length"in t&&(!e&&!t.length||t.length-1 in t&&v(t[0]))&&!t.nodeType&&t!==h}function fb(r){return r=Pt(r)[0]||T("Invalid scope")||{},function(t){var e=r.current||r.nativeElement||r;return Pt(t,e.querySelectorAll?e:e===r?T("Invalid scope")||a.createElement("div"):r)}}function gb(t){return t.sort(function(){return.5-Math.random()})}function hb(t){if(s(t))return t;var p=v(t)?t:{each:t},_=jt(p.ease),m=p.from||0,g=parseFloat(p.base)||0,y={},e=0<m&&m<1,T=isNaN(m)||e,b=p.axis,w=m,x=m;return r(m)?w=x={center:.5,edges:.5,end:1}[m]||0:!e&&T&&(w=m[0],x=m[1]),function(t,e,r){var i,n,a,s,o,u,h,l,f,c=(r||p).length,d=y[c];if(!d){if(!(f="auto"===p.grid?0:(p.grid||[1,q])[1])){for(h=-q;h<(h=r[f++].getBoundingClientRect().left)&&f<c;);f<c&&f--}for(d=y[c]=[],i=T?Math.min(f,c)*w-.5:m%f,n=f===q?0:T?c*x/f-.5:m/f|0,l=q,u=h=0;u<c;u++)a=u%f-i,s=n-(u/f|0),d[u]=o=b?Math.abs("y"===b?s:a):H(a*a+s*s),h<o&&(h=o),o<l&&(l=o);"random"===m&&gb(d),d.max=h-l,d.min=l,d.v=c=(parseFloat(p.amount)||parseFloat(p.each)*(c<f?c-1:b?"y"===b?c/f:f:Math.max(f,c/f))||0)*("edges"===m?-1:1),d.b=c<0?g-c:g,d.u=_a(p.amount||p.each)||0,_=_&&c<0?Yt(_):_}return c=(d[t]-d.min)/d.max||0,la(d.b+(_?_(c):c)*d.v)+d.u}}function ib(i){var n=Math.pow(10,((i+"").split(".")[1]||"").length);return function(e){var r=la(Math.round(parseFloat(e)/i)*i*n);return(r-r%1)/n+(t(e)?0:_a(e))}}function jb(h,e){var l,f,r=K(h);return!r&&v(h)&&(l=r=h.radius||q,h.values?(h=Pt(h.values),(f=!t(h[0]))&&(l*=l)):h=ib(h.increment)),Za(e,r?s(h)?function(t){return f=h(t),Math.abs(f-t)<=l?f:t}:function(e){for(var r,i,n=parseFloat(f?e.x:e),a=parseFloat(f?e.y:0),s=q,o=0,u=h.length;u--;)(r=f?(r=h[u].x-n)*r+(i=h[u].y-a)*i:Math.abs(h[u]-n))<s&&(s=r,o=u);return o=!l||s<=l?h[o]:e,f||o===e||t(e)?o:o+_a(e)}:ib(h))}function kb(t,e,r,i){return Za(K(t)?!e:!0===r?!!(r=0):!i,function(){return K(t)?t[~~(Math.random()*t.length)]:(r=r||1e-5)&&(i=r<1?Math.pow(10,(r+"").length-2):1)&&Math.floor(Math.round((t-r/2+Math.random()*(e-t+.99*r))/r)*r*i)/i})}function ob(e,r,t){return Za(t,function(t){return e[~~r(t)]})}function rb(t){return t.replace(tt,function(t){var e=t.indexOf("[")+1,r=t.substring(e||7,e?t.indexOf("]"):t.length-1).split(et);return kb(e?r:+r[0],e?0:+r[1],+r[2]||1e-5)})}function ub(t,e,r){var i,n,a,s=t.labels,o=q;for(i in s)(n=s[i]-e)<0==!!r&&n&&o>(n=Math.abs(n))&&(a=i,o=n);return a}function wb(t){return Ca(t),t.scrollTrigger&&t.scrollTrigger.kill(!!L),t.progress()<1&&At(t,"onInterrupt"),t}function zb(t){if(t)if(t=!t.name&&t.default||t,x()||t.headless){var e=t.name,r=s(t),i=e&&!r&&t.init?function(){this._props=[]}:t,n={init:V,render:_e,add:Ht,kill:Te,modifier:ve,rawVars:0},a={targetTest:0,get:0,getSetter:ue,aliases:{},register:0};if(It(),t!==i){if(mt[e])return;ta(i,ta(xa(t,n),a)),bt(i.prototype,bt(n,xa(t,a))),mt[i.prop=e]=i,t.targetTest&&(yt.push(i),dt[e]=1),e=("css"===e?"CSS":e.charAt(0).toUpperCase()+e.substr(1))+"Plugin"}U(e,i),t.register&&t.register(Fe,i,we)}else Dt.push(t)}function Cb(t,e,r){return(6*(t+=t<0?1:1<t?-1:0)<1?e+(r-e)*t*6:t<.5?r:3*t<2?e+(r-e)*(2/3-t)*6:e)*zt+.5|0}function Db(e,r,i){var n,a,s,o,u,h,l,f,c,d,p=e?t(e)?[e>>16,e>>8&zt,e&zt]:0:Rt.black;if(!p){if(","===e.substr(-1)&&(e=e.substr(0,e.length-1)),Rt[e])p=Rt[e];else if("#"===e.charAt(0)){if(e.length<6&&(e="#"+(n=e.charAt(1))+n+(a=e.charAt(2))+a+(s=e.charAt(3))+s+(5===e.length?e.charAt(4)+e.charAt(4):"")),9===e.length)return[(p=parseInt(e.substr(1,6),16))>>16,p>>8&zt,p&zt,parseInt(e.substr(7),16)/255];p=[(e=parseInt(e.substr(1),16))>>16,e>>8&zt,e&zt]}else if("hsl"===e.substr(0,3))if(p=d=e.match(rt),r){if(~e.indexOf("="))return p=e.match(it),i&&p.length<4&&(p[3]=1),p}else o=+p[0]%360/360,u=p[1]/100,n=2*(h=p[2]/100)-(a=h<=.5?h*(u+1):h+u-h*u),3<p.length&&(p[3]*=1),p[0]=Cb(o+1/3,n,a),p[1]=Cb(o,n,a),p[2]=Cb(o-1/3,n,a);else p=e.match(rt)||Rt.transparent;p=p.map(Number)}return r&&!d&&(n=p[0]/zt,a=p[1]/zt,s=p[2]/zt,h=((l=Math.max(n,a,s))+(f=Math.min(n,a,s)))/2,l===f?o=u=0:(c=l-f,u=.5<h?c/(2-l-f):c/(l+f),o=l===n?(a-s)/c+(a<s?6:0):l===a?(s-n)/c+2:(n-a)/c+4,o*=60),p[0]=~~(o+.5),p[1]=~~(100*u+.5),p[2]=~~(100*h+.5)),i&&p.length<4&&(p[3]=1),p}function Eb(t){var r=[],i=[],n=-1;return t.split(Et).forEach(function(t){var e=t.match(nt)||[];r.push.apply(r,e),i.push(n+=e.length+1)}),r.c=i,r}function Fb(t,e,r){var i,n,a,s,o="",u=(t+o).match(Et),h=e?"hsla(":"rgba(",l=0;if(!u)return t;if(u=u.map(function(t){return(t=Db(t,e,1))&&h+(e?t[0]+","+t[1]+"%,"+t[2]+"%,"+t[3]:t.join(","))+")"}),r&&(a=Eb(t),(i=r.c).join(o)!==a.c.join(o)))for(s=(n=t.replace(Et,"1").split(nt)).length-1;l<s;l++)o+=n[l]+(~i.indexOf(l)?u.shift()||h+"0,0,0,0)":(a.length?a:u.length?u:r).shift());if(!n)for(s=(n=t.split(Et)).length-1;l<s;l++)o+=n[l]+u[l];return o+n[s]}function Ib(t){var e,r=t.join(" ");if(Et.lastIndex=0,Et.test(r))return e=Ft.test(r),t[1]=Fb(t[1],e),t[0]=Fb(t[0],e,Eb(t[1])),!0}function Rb(t){var e=(t+"").split("("),r=Bt[e[0]];return r&&1<e.length&&r.config?r.config.apply(null,~t.indexOf("{")?[function _parseObjectInString(t){for(var e,r,i,n={},a=t.substr(1,t.length-3).split(":"),s=a[0],o=1,u=a.length;o<u;o++)r=a[o],e=o!==u-1?r.lastIndexOf(","):r.length,i=r.substr(0,e),n[s]=isNaN(i)?i.replace(Ut,"").trim():+i,s=r.substr(e+1).trim();return n}(e[1])]:function _valueInParentheses(t){var e=t.indexOf("(")+1,r=t.indexOf(")"),i=t.indexOf("(",e);return t.substring(e,~i&&i<r?t.indexOf(")",r+1):r)}(t).split(",").map(ra)):Bt._CE&&Nt.test(t)?Bt._CE("",t):r}function Ub(t,e,r,i){void 0===r&&(r=function easeOut(t){return 1-e(1-t)}),void 0===i&&(i=function easeInOut(t){return t<.5?e(2*t)/2:1-e(2*(1-t))/2});var n,a={easeIn:e,easeOut:r,easeInOut:i};return ja(t,function(t){for(var e in Bt[t]=ht[t]=a,Bt[n=t.toLowerCase()]=r,a)Bt[n+("easeIn"===e?".in":"easeOut"===e?".out":".inOut")]=Bt[t+"."+e]=a[e]}),a}function Vb(e){return function(t){return t<.5?(1-e(1-2*t))/2:.5+e(2*(t-.5))/2}}function Wb(r,t,e){function Gm(t){return 1===t?1:i*Math.pow(2,-10*t)*Q((t-a)*n)+1}var i=1<=t?t:1,n=(e||(r?.3:.45))/(t<1?t:1),a=n/G*(Math.asin(1/i)||0),s="out"===r?Gm:"in"===r?function(t){return 1-Gm(1-t)}:Vb(Gm);return n=G/n,s.config=function(t,e){return Wb(r,t,e)},s}function Xb(e,r){function Om(t){return t?--t*t*((r+1)*t+r)+1:0}void 0===r&&(r=1.70158);var t="out"===e?Om:"in"===e?function(t){return 1-Om(1-t)}:Vb(Om);return t.config=function(t){return Xb(e,t)},t}var F,L,l,I,h,n,a,i,o,f,c,d,p,_,m,g,b,k,O,M,C,P,A,D,z,E,B,N,Y={autoSleep:120,force3D:"auto",nullTargetWarn:1,units:{lineHeight:""}},j={duration:.5,overwrite:!1,delay:0},q=1e8,X=1/q,G=2*Math.PI,Z=G/4,W=0,H=Math.sqrt,$=Math.cos,Q=Math.sin,J="function"==typeof ArrayBuffer&&ArrayBuffer.isView||function(){},K=Array.isArray,tt=/random\([^)]+\)/g,et=/,\s*/g,rt=/(?:-?\.?\d|\.)+/gi,it=/[-+=.]*\d+[.e\-+]*\d*[e\-+]*\d*/g,nt=/[-+=.]*\d+[.e-]*\d*[a-z%]*/g,at=/[-+=.]*\d+\.?\d*(?:e-|e\+)?\d*/gi,st=/[+-]=-?[.\d]+/,ot=/[^,'"\[\]\s]+/gi,ut=/^[+\-=e\s\d]*\d+[.\d]*([a-z]*|%)\s*$/i,ht={},lt={suppressEvents:!0,isStart:!0,kill:!1},ft={suppressEvents:!0,kill:!1},ct={suppressEvents:!0},dt={},pt=[],_t={},mt={},gt={},vt=30,yt=[],Tt="",bt=function _merge(t,e){for(var r in e)t[r]=e[r];return t},wt=function _animationCycle(t,e){var r=Math.floor(t=la(t/e));return t&&r===t?r-1:r},xt=function _isFromOrFromStart(t){var e=t.data;return"isFromStart"===e||"isStart"===e},kt={_start:0,endTime:V,totalDuration:V},Ot=function _parsePosition(t,e,i){var n,a,s,o=t.labels,u=t._recent||kt,h=t.duration()>=q?u.endTime(!1):t._dur;return r(e)&&(isNaN(e)||e in o)?(a=e.charAt(0),s="%"===e.substr(-1),n=e.indexOf("="),"<"===a||">"===a?(0<=n&&(e=e.replace(/=/,"")),("<"===a?u._start:u.endTime(0<=u._repeat))+(parseFloat(e.substr(1))||0)*(s?(n<0?u:i).totalDuration()/100:1)):n<0?(e in o||(o[e]=h),o[e]):(a=parseFloat(e.charAt(n-1)+e.substr(n+1)),s&&i&&(a=a/100*(K(i)?i[0]:i).totalDuration()),1<n?_parsePosition(t,e.substr(0,n-1),i)+a:h+a)):null==e?h:+e},Mt=function _clamp(t,e,r){return r<t?t:e<r?e:r},Ct=[].slice,Pt=function toArray(t,e,i){return l&&!e&&l.selector?l.selector(t):!r(t)||i||!n&&It()?K(t)?function _flatten(t,e,i){return void 0===i&&(i=[]),t.forEach(function(t){return r(t)&&!e||cb(t,1)?i.push.apply(i,Pt(t)):i.push(t)})||i}(t,i):cb(t)?Ct.call(t,0):t?[t]:[]:Ct.call((e||a).querySelectorAll(t),0)},St=function mapRange(e,t,r,i,n){var a=t-e,s=i-r;return Za(n,function(t){return r+((t-e)/a*s||0)})},At=function _callback(t,e,r){var i,n,a,s=t.vars,o=s[e],u=l,h=t._ctx;if(o)return i=s[e+"Params"],n=s.callbackScope||t,r&&pt.length&&oa(),h&&(l=h),a=i?o.apply(n,i):o.call(n),l=u,a},Dt=[],zt=255,Rt={aqua:[0,zt,zt],lime:[0,zt,0],silver:[192,192,192],black:[0,0,0],maroon:[128,0,0],teal:[0,128,128],blue:[0,0,zt],navy:[0,0,128],white:[zt,zt,zt],olive:[128,128,0],yellow:[zt,zt,0],orange:[zt,165,0],gray:[128,128,128],purple:[128,0,128],green:[0,128,0],red:[zt,0,0],pink:[zt,192,203],cyan:[0,zt,zt],transparent:[zt,zt,zt,0]},Et=function(){var t,e="(?:\\b(?:(?:rgb|rgba|hsl|hsla)\\(.+?\\))|\\B#(?:[0-9a-f]{3,4}){1,2}\\b";for(t in Rt)e+="|"+t+"\\b";return new RegExp(e+")","gi")}(),Ft=/hsl[a]?\(/,Lt=(O=Date.now,M=500,C=33,P=O(),A=P,z=D=1e3/240,g={time:0,frame:0,tick:function tick(){zl(!0)},deltaRatio:function deltaRatio(t){return b/(1e3/(t||60))},wake:function wake(){o&&(!n&&x()&&(h=n=window,a=h.document||{},ht.gsap=Fe,(h.gsapVersions||(h.gsapVersions=[])).push(Fe.version),R(i||h.GreenSockGlobals||!h.gsap&&h||{}),Dt.forEach(zb)),m="undefined"!=typeof requestAnimationFrame&&requestAnimationFrame,p&&g.sleep(),_=m||function(t){return setTimeout(t,z-1e3*g.time+1|0)},d=1,zl(2))},sleep:function sleep(){(m?cancelAnimationFrame:clearTimeout)(p),d=0,_=V},lagSmoothing:function lagSmoothing(t,e){M=t||1/0,C=Math.min(e||33,M)},fps:function fps(t){D=1e3/(t||240),z=1e3*g.time+D},add:function add(n,t,e){var a=t?function(t,e,r,i){n(t,e,r,i),g.remove(a)}:n;return g.remove(n),E[e?"unshift":"push"](a),It(),a},remove:function remove(t,e){~(e=E.indexOf(t))&&E.splice(e,1)&&e<=k&&k--},_listeners:E=[]}),It=function _wake(){return!d&&Lt.wake()},Bt={},Nt=/^[\d.\-M][\d.\-,\s]/,Ut=/["']/g,Yt=function _invertEase(e){return function(t){return 1-e(1-t)}},jt=function _parseEase(t,e){return t&&(s(t)?t:Bt[t]||Rb(t))||e};function zl(t){var e,r,i,n,a=O()-A,s=!0===t;if((M<a||a<0)&&(P+=a-C),(0<(e=(i=(A+=a)-P)-z)||s)&&(n=++g.frame,b=i-1e3*g.time,g.time=i/=1e3,z+=e+(D<=e?0:D-e),r=1),s||(p=_(zl)),r)for(k=0;k<E.length;k++)E[k](i,b,n,t)}function dn(t){return t<N?B*t*t:t<.7272727272727273?B*Math.pow(t-1.5/2.75,2)+.75:t<.9090909090909092?B*(t-=2.25/2.75)*t+.9375:B*Math.pow(t-2.625/2.75,2)+.984375}ja("Linear,Quad,Cubic,Quart,Quint,Strong",function(t,e){var r=e<5?e+1:e;Ub(t+",Power"+(r-1),e?function(t){return Math.pow(t,r)}:function(t){return t},function(t){return 1-Math.pow(1-t,r)},function(t){return t<.5?Math.pow(2*t,r)/2:1-Math.pow(2*(1-t),r)/2})}),Bt.Linear.easeNone=Bt.none=Bt.Linear.easeIn,Ub("Elastic",Wb("in"),Wb("out"),Wb()),B=7.5625,N=1/2.75,Ub("Bounce",function(t){return 1-dn(1-t)},dn),Ub("Expo",function(t){return Math.pow(2,10*(t-1))*t+t*t*t*t*t*t*(1-t)}),Ub("Circ",function(t){return-(H(1-t*t)-1)}),Ub("Sine",function(t){return 1===t?1:1-$(t*Z)}),Ub("Back",Xb("in"),Xb("out"),Xb()),Bt.SteppedEase=Bt.steps=ht.SteppedEase={config:function config(t,e){void 0===t&&(t=1);var r=1/t,i=t+(e?0:1),n=e?1:0;return function(t){return((i*Mt(0,.99999999,t)|0)+n)*r}}},j.ease=Bt["quad.out"],ja("onComplete,onUpdate,onStart,onRepeat,onReverseComplete,onInterrupt",function(t){return Tt+=t+","+t+"Params,"});var Vt,qt=function GSCache(t,e){this.id=W++,(t._gsap=this).target=t,this.harness=e,this.get=e?e.get:ia,this.set=e?e.getSetter:ue},Xt=((Vt=Animation.prototype).delay=function delay(t){return t||0===t?(this.parent&&this.parent.smoothChildTiming&&this.startTime(this._start+t-this._delay),this._delay=t,this):this._delay},Vt.duration=function duration(t){return arguments.length?this.totalDuration(0<this._repeat?t+(t+this._rDelay)*this._repeat:t):this.totalDuration()&&this._dur},Vt.totalDuration=function totalDuration(t){return arguments.length?(this._dirty=0,Ua(this,this._repeat<0?t:(t-this._repeat*this._rDelay)/(this._repeat+1))):this._tDur},Vt.totalTime=function totalTime(t,e){if(It(),!arguments.length)return this._tTime;var r=this._dp;if(r&&r.smoothChildTiming&&this._ts){for(La(this,t),!r._dp||r.parent||Ma(r,this);r&&r.parent;)r.parent._time!==r._start+(0<=r._ts?r._tTime/r._ts:(r.totalDuration()-r._tTime)/-r._ts)&&r.totalTime(r._tTime,!0),r=r.parent;!this.parent&&this._dp.autoRemoveChildren&&(0<this._ts&&t<this._tDur||this._ts<0&&0<t||!this._tDur&&!t)&&Na(this._dp,this,this._start-this._delay)}return(this._tTime!==t||!this._dur&&!e||this._initted&&Math.abs(this._zTime)===X||!this._initted&&this._dur&&t||!t&&!this._initted&&(this.add||this._ptLookup))&&(this._ts||(this._pTime=t),qa(this,t,e)),this},Vt.time=function time(t,e){return arguments.length?this.totalTime(Math.min(this.totalDuration(),t+Ha(this))%(this._dur+this._rDelay)||(t?this._dur:0),e):this._time},Vt.totalProgress=function totalProgress(t,e){return arguments.length?this.totalTime(this.totalDuration()*t,e):this.totalDuration()?Math.min(1,this._tTime/this._tDur):0<=this.rawTime()&&this._initted?1:0},Vt.progress=function progress(t,e){return arguments.length?this.totalTime(this.duration()*(!this._yoyo||1&this.iteration()?t:1-t)+Ha(this),e):this.duration()?Math.min(1,this._time/this._dur):0<this.rawTime()?1:0},Vt.iteration=function iteration(t,e){var r=this.duration()+this._rDelay;return arguments.length?this.totalTime(this._time+(t-1)*r,e):this._repeat?wt(this._tTime,r)+1:1},Vt.timeScale=function timeScale(t,e){if(!arguments.length)return this._rts===-X?0:this._rts;if(this._rts===t)return this;var r=this.parent&&this._ts?Ja(this.parent._time,this):this._tTime,i=this._rts<0;this._rts=+t||0,this._ts=this._ps||t===-X?0:this._rts;var n=this.totalDuration();return(i!=this._rts<0||0<r&&r<n)&&this.totalTime(Mt(-Math.abs(this._delay),n,r),!1!==e),Ka(this),function _recacheAncestors(t){for(var e=t.parent;e&&e.parent;)e._dirty=1,e.totalDuration(),e=e.parent;return t}(this)},Vt.paused=function paused(t){if(!arguments.length)return this._ps;if(this._ps!==t)if(this._ps=t)this._pTime=this._tTime||Math.max(-this._delay,this.rawTime()),this._ts=this._act=0;else{It(),this._ts=this._rts;var e,r=this.parent&&!this.parent.smoothChildTiming?this.rawTime():this._tTime||this._pTime,i=1===this.progress()&&Math.abs(this._zTime)!==X;if(i)for(this._tTime-=X,e=this._first;e;){if(!e._dur&&e._zTime<0&&e._ts&&e._start<=r+X){i=!1;break}e=e._next}this.totalTime(r,i)}return this},Vt.startTime=function startTime(t){if(arguments.length){this._start=la(t);var e=this.parent||this._dp;return!e||!e._sort&&this.parent||Na(e,this,this._start-this._delay),this}return this._start},Vt.endTime=function endTime(t){return this._start+(w(t)?this.totalDuration():this.duration())/Math.abs(this._ts||1)},Vt.rawTime=function rawTime(t){var e=this.parent||this._dp;return e?t&&(!this._ts||this._repeat&&this._time&&this.totalProgress()<1)?this._tTime%(this._dur+this._rDelay):this._ts?Ja(e.rawTime(t),this):this._tTime:this._tTime},Vt.revert=function revert(t){void 0===t&&(t=ct);var e=L;return L=t,pa(this)&&(this.timeline&&this.timeline.revert(t),this.totalTime(-.01,t.suppressEvents)),"nested"!==this.data&&!1!==t.kill&&this.kill(),L=e,this},Vt.globalTime=function globalTime(t){for(var e=this,r=arguments.length?t:e.rawTime();e;)r=e._start+r/(Math.abs(e._ts)||1),e=e._dp;return!this.parent&&this._sat?this._sat.globalTime(t):r},Vt.repeat=function repeat(t){return arguments.length?(this._repeat=t===1/0?-2:t,Va(this)):-2===this._repeat?1/0:this._repeat},Vt.repeatDelay=function repeatDelay(t){if(arguments.length){var e=this._time;return this._rDelay=t,Va(this),e?this.time(e):this}return this._rDelay},Vt.yoyo=function yoyo(t){return arguments.length?(this._yoyo=t,this):this._yoyo},Vt.seek=function seek(t,e){return this.totalTime(Ot(this,t),w(e))},Vt.restart=function restart(t,e){return this.play().totalTime(t?-this._delay:0,w(e)),this._dur||(this._zTime=-X),this},Vt.play=function play(t,e){return null!=t&&this.seek(t,e),this.reversed(!1).paused(!1)},Vt.reverse=function reverse(t,e){return null!=t&&this.seek(t||this.totalDuration(),e),this.reversed(!0).paused(!1)},Vt.pause=function pause(t,e){return null!=t&&this.seek(t,e),this.paused(!0)},Vt.resume=function resume(){return this.paused(!1)},Vt.reversed=function reversed(t){return arguments.length?(!!t!==this.reversed()&&this.timeScale(-this._rts||(t?-X:0)),this):this._rts<0},Vt.invalidate=function invalidate(){return this._initted=this._act=0,this._zTime=-X,this},Vt.isActive=function isActive(){var t,e=this.parent||this._dp,r=this._start;return!(e&&!(this._ts&&this._initted&&e.isActive()&&(t=e.rawTime(!0))>=r&&t<this.endTime(!0)-X))},Vt.eventCallback=function eventCallback(t,e,r){var i=this.vars;return 1<arguments.length?(e?(i[t]=e,r&&(i[t+"Params"]=r),"onUpdate"===t&&(this._onUpdate=e)):delete i[t],this):i[t]},Vt.then=function then(t){var i=this,n=i._prom;return new Promise(function(e){function Fo(){var t=i.then;i.then=null,n&&n(),s(r)&&(r=r(i))&&(r.then||r===i)&&(i.then=t),e(r),i.then=t}var r=s(t)?t:sa;i._initted&&1===i.totalProgress()&&0<=i._ts||!i._tTime&&i._ts<0?Fo():i._prom=Fo})},Vt.kill=function kill(){wb(this)},Animation);function Animation(t){this.vars=t,this._delay=+t.delay||0,(this._repeat=t.repeat===1/0?-2:t.repeat||0)&&(this._rDelay=t.repeatDelay||0,this._yoyo=!!t.yoyo||!!t.yoyoEase),this._ts=1,Ua(this,+t.duration,1,1),this.data=t.data,l&&(this._ctx=l).data.push(this),d||Lt.wake()}ta(Xt.prototype,{_time:0,_start:0,_end:0,_tTime:0,_tDur:0,_dirty:0,_repeat:0,_yoyo:!1,parent:null,_initted:!1,_rDelay:0,_ts:1,_dp:0,ratio:0,_zTime:-X,_prom:0,_ps:!1,_rts:1});var Gt=function(i){function Timeline(t,e){var r;return void 0===t&&(t={}),(r=i.call(this,t)||this).labels={},r.smoothChildTiming=!!t.smoothChildTiming,r.autoRemoveChildren=!!t.autoRemoveChildren,r._sort=w(t.sortChildren),I&&Na(t.parent||I,_assertThisInitialized(r),e),t.reversed&&r.reverse(),t.paused&&r.paused(!0),t.scrollTrigger&&Oa(_assertThisInitialized(r),t.scrollTrigger),r}_inheritsLoose(Timeline,i);var e=Timeline.prototype;return e.to=function to(t,e,r){return Ya(0,arguments,this),this},e.from=function from(t,e,r){return Ya(1,arguments,this),this},e.fromTo=function fromTo(t,e,r,i){return Ya(2,arguments,this),this},e.set=function set(t,e,r){return e.duration=0,e.parent=this,ya(e).repeatDelay||(e.repeat=0),e.immediateRender=!!e.immediateRender,new te(t,e,Ot(this,r),1),this},e.call=function call(t,e,r){return Na(this,te.delayedCall(0,t,e),r)},e.staggerTo=function staggerTo(t,e,r,i,n,a,s){return r.duration=e,r.stagger=r.stagger||i,r.onComplete=a,r.onCompleteParams=s,r.parent=this,new te(t,r,Ot(this,n)),this},e.staggerFrom=function staggerFrom(t,e,r,i,n,a,s){return r.runBackwards=1,ya(r).immediateRender=w(r.immediateRender),this.staggerTo(t,e,r,i,n,a,s)},e.staggerFromTo=function staggerFromTo(t,e,r,i,n,a,s,o){return i.startAt=r,ya(i).immediateRender=w(i.immediateRender),this.staggerTo(t,e,i,n,a,s,o)},e.render=function render(t,e,r){var i,n,a,s,o,u,h,l,f,c,d,p,_=this._time,m=this._dirty?this.totalDuration():this._tDur,g=this._dur,v=t<=0?0:la(t),y=this._zTime<0!=t<0&&(this._initted||!g);if(this!==I&&m<v&&0<=t&&(v=m),v!==this._tTime||r||y){if(_!==this._time&&g&&(v+=this._time-_,t+=this._time-_),i=v,f=this._start,u=!(l=this._ts),y&&(g||(_=this._zTime),!t&&e||(this._zTime=t)),this._repeat){if(d=this._yoyo,o=g+this._rDelay,this._repeat<-1&&t<0)return this.totalTime(100*o+t,e,r);if(i=la(v%o),v===m?(s=this._repeat,i=g):((s=~~(c=la(v/o)))&&s===c&&(i=g,s--),g<i&&(i=g)),c=wt(this._tTime,o),!_&&this._tTime&&c!==s&&this._tTime-c*o-this._dur<=0&&(c=s),d&&1&s&&(i=g-i,p=1),s!==c&&!this._lock){var T=d&&1&c,b=T===(d&&1&s);if(s<c&&(T=!T),_=T?0:v%g?g:v,this._lock=1,this.render(_||(p?0:la(s*o)),e,!g)._lock=0,this._tTime=v,!e&&this.parent&&At(this,"onRepeat"),this.vars.repeatRefresh&&!p&&(this.invalidate()._lock=1,c=s),_&&_!==this._time||u!=!this._ts||this.vars.onRepeat&&!this.parent&&!this._act)return this;if(g=this._dur,m=this._tDur,b&&(this._lock=2,_=T?g:-1e-4,this.render(_,!0),this.vars.repeatRefresh&&!p&&this.invalidate()),this._lock=0,!this._ts&&!u)return this}}if(this._hasPause&&!this._forcing&&this._lock<2&&(h=function _findNextPauseTween(t,e,r){var i;if(e<r)for(i=t._first;i&&i._start<=r;){if("isPause"===i.data&&i._start>e)return i;i=i._next}else for(i=t._last;i&&i._start>=r;){if("isPause"===i.data&&i._start<e)return i;i=i._prev}}(this,la(_),la(i)))&&(v-=i-(i=h._start)),this._tTime=v,this._time=i,this._act=!!l,this._initted||(this._onUpdate=this.vars.onUpdate,this._initted=1,this._zTime=t,_=0),!_&&v&&g&&!e&&!c&&(At(this,"onStart"),this._tTime!==v))return this;if(_<=i&&0<=t)for(n=this._first;n;){if(a=n._next,(n._act||i>=n._start)&&n._ts&&h!==n){if(n.parent!==this)return this.render(t,e,r);if(n.render(0<n._ts?(i-n._start)*n._ts:(n._dirty?n.totalDuration():n._tDur)+(i-n._start)*n._ts,e,r),i!==this._time||!this._ts&&!u){h=0,a&&(v+=this._zTime=-X);break}}n=a}else{n=this._last;for(var w=t<0?t:i;n;){if(a=n._prev,(n._act||w<=n._end)&&n._ts&&h!==n){if(n.parent!==this)return this.render(t,e,r);if(n.render(0<n._ts?(w-n._start)*n._ts:(n._dirty?n.totalDuration():n._tDur)+(w-n._start)*n._ts,e,r||L&&pa(n)),i!==this._time||!this._ts&&!u){h=0,a&&(v+=this._zTime=w?-X:X);break}}n=a}}if(h&&!e&&(this.pause(),h.render(_<=i?0:-X)._zTime=_<=i?1:-1,this._ts))return this._start=f,Ka(this),this.render(t,e,r);this._onUpdate&&!e&&At(this,"onUpdate",!0),(v===m&&this._tTime>=this.totalDuration()||!v&&_)&&(f!==this._start&&Math.abs(l)===Math.abs(this._ts)||this._lock||(!t&&g||!(v===m&&0<this._ts||!v&&this._ts<0)||Ca(this,1),e||t<0&&!_||!v&&!_&&m||(At(this,v===m&&0<=t?"onComplete":"onReverseComplete",!0),!this._prom||v<m&&0<this.timeScale()||this._prom())))}return this},e.add=function add(e,i){var n=this;if(t(i)||(i=Ot(this,i,e)),!(e instanceof Xt)){if(K(e))return e.forEach(function(t){return n.add(t,i)}),this;if(r(e))return this.addLabel(e,i);if(!s(e))return this;e=te.delayedCall(0,e)}return this!==e?Na(this,e,i):this},e.getChildren=function getChildren(t,e,r,i){void 0===t&&(t=!0),void 0===e&&(e=!0),void 0===r&&(r=!0),void 0===i&&(i=-q);for(var n=[],a=this._first;a;)a._start>=i&&(a instanceof te?e&&n.push(a):(r&&n.push(a),t&&n.push.apply(n,a.getChildren(!0,e,r)))),a=a._next;return n},e.getById=function getById(t){for(var e=this.getChildren(1,1,1),r=e.length;r--;)if(e[r].vars.id===t)return e[r]},e.remove=function remove(t){return r(t)?this.removeLabel(t):s(t)?this.killTweensOf(t):(t.parent===this&&Ba(this,t),t===this._recent&&(this._recent=this._last),Da(this))},e.totalTime=function totalTime(t,e){return arguments.length?(this._forcing=1,!this._dp&&this._ts&&(this._start=la(Lt.time-(0<this._ts?t/this._ts:(this.totalDuration()-t)/-this._ts))),i.prototype.totalTime.call(this,t,e),this._forcing=0,this):this._tTime},e.addLabel=function addLabel(t,e){return this.labels[t]=Ot(this,e),this},e.removeLabel=function removeLabel(t){return delete this.labels[t],this},e.addPause=function addPause(t,e,r){var i=te.delayedCall(0,e||V,r);return i.data="isPause",this._hasPause=1,Na(this,i,Ot(this,t))},e.removePause=function removePause(t){var e=this._first;for(t=Ot(this,t);e;)e._start===t&&"isPause"===e.data&&Ca(e),e=e._next},e.killTweensOf=function killTweensOf(t,e,r){for(var i=this.getTweensOf(t,r),n=i.length;n--;)Zt!==i[n]&&i[n].kill(t,e);return this},e.getTweensOf=function getTweensOf(e,r){for(var i,n=[],a=Pt(e),s=this._first,o=t(r);s;)s instanceof te?na(s._targets,a)&&(o?(!Zt||s._initted&&s._ts)&&s.globalTime(0)<=r&&s.globalTime(s.totalDuration())>r:!r||s.isActive())&&n.push(s):(i=s.getTweensOf(a,r)).length&&n.push.apply(n,i),s=s._next;return n},e.tweenTo=function tweenTo(t,e){e=e||{};var r,i=this,n=Ot(i,t),a=e.startAt,s=e.onStart,o=e.onStartParams,u=e.immediateRender,h=te.to(i,ta({ease:e.ease||"none",lazy:!1,immediateRender:!1,time:n,overwrite:"auto",duration:e.duration||Math.abs((n-(a&&"time"in a?a.time:i._time))/i.timeScale())||X,onStart:function onStart(){if(i.pause(),!r){var t=e.duration||Math.abs((n-(a&&"time"in a?a.time:i._time))/i.timeScale());h._dur!==t&&Ua(h,t,0,1).render(h._time,!0,!0),r=1}s&&s.apply(h,o||[])}},e));return u?h.render(0):h},e.tweenFromTo=function tweenFromTo(t,e,r){return this.tweenTo(e,ta({startAt:{time:Ot(this,t)}},r))},e.recent=function recent(){return this._recent},e.nextLabel=function nextLabel(t){return void 0===t&&(t=this._time),ub(this,Ot(this,t))},e.previousLabel=function previousLabel(t){return void 0===t&&(t=this._time),ub(this,Ot(this,t),1)},e.currentLabel=function currentLabel(t){return arguments.length?this.seek(t,!0):this.previousLabel(this._time+X)},e.shiftChildren=function shiftChildren(t,e,r){void 0===r&&(r=0);var i,n=this._first,a=this.labels;for(t=la(t);n;)n._start>=r&&(n._start+=t,n._end+=t),n=n._next;if(e)for(i in a)a[i]>=r&&(a[i]+=t);return Da(this)},e.invalidate=function invalidate(t){var e=this._first;for(this._lock=0;e;)e.invalidate(t),e=e._next;return i.prototype.invalidate.call(this,t)},e.clear=function clear(t){void 0===t&&(t=!0);for(var e,r=this._first;r;)e=r._next,this.remove(r),r=e;return this._dp&&(this._time=this._tTime=this._pTime=0),t&&(this.labels={}),Da(this)},e.totalDuration=function totalDuration(t){var e,r,i,n=0,a=this,s=a._last,o=q;if(arguments.length)return a.timeScale((a._repeat<0?a.duration():a.totalDuration())/(a.reversed()?-t:t));if(a._dirty){for(i=a.parent;s;)e=s._prev,s._dirty&&s.totalDuration(),o<(r=s._start)&&a._sort&&s._ts&&!a._lock?(a._lock=1,Na(a,s,r-s._delay,1)._lock=0):o=r,r<0&&s._ts&&(n-=r,(!i&&!a._dp||i&&i.smoothChildTiming)&&(a._start+=la(r/a._ts),a._time-=r,a._tTime-=r),a.shiftChildren(-r,!1,-Infinity),o=0),s._end>n&&s._ts&&(n=s._end),s=e;Ua(a,a===I&&a._time>n?a._time:n,1,1),a._dirty=0}return a._tDur},Timeline.updateRoot=function updateRoot(t){if(I._ts&&(qa(I,Ja(t,I)),f=Lt.frame),Lt.frame>=vt){vt+=Y.autoSleep||120;var e=I._first;if((!e||!e._ts)&&Y.autoSleep&&Lt._listeners.length<2){for(;e&&!e._ts;)e=e._next;e||Lt.sleep()}}},Timeline}(Xt);ta(Gt.prototype,{_lock:0,_hasPause:0,_forcing:0});function cc(t,e,i,n,a,o){var u,h,l,f;if(mt[t]&&!1!==(u=new mt[t]).init(a,u.rawVars?e[t]:function _processVars(t,e,i,n,a){if(s(t)&&(t=Qt(t,a,e,i,n)),!v(t)||t.style&&t.nodeType||K(t)||J(t))return r(t)?Qt(t,a,e,i,n):t;var o,u={};for(o in t)u[o]=Qt(t[o],a,e,i,n);return u}(e[t],n,a,o,i),i,n,o)&&(i._pt=h=new we(i._pt,a,t,0,1,u.render,u,0,u.priority),i!==c))for(l=i._ptLookup[i._targets.indexOf(a)],f=u._props.length;f--;)l[u._props[f]]=h;return u}function ic(t,r,e,i){var n,a,s=r.ease||i||"power1.inOut";if(K(r))a=e[t]||(e[t]=[]),r.forEach(function(t,e){return a.push({t:e/(r.length-1)*100,v:t,e:s})});else for(n in r)a=e[n]||(e[n]=[]),"ease"===n||a.push({t:parseFloat(t),v:r[n],e:s})}var Zt,Wt,Ht=function _addPropTween(t,e,i,n,a,o,u,h,l,f){s(n)&&(n=n(a||0,t,o));var c,d=t[e],p="get"!==i?i:s(d)?l?t[e.indexOf("set")||!s(t["get"+e.substr(3)])?e:"get"+e.substr(3)](l):t[e]():d,_=s(d)?l?se:ae:ie;if(r(n)&&(~n.indexOf("random(")&&(n=rb(n)),"="===n.charAt(1)&&(!(c=ma(p,n)+(_a(p)||0))&&0!==c||(n=c))),!f||p!==n||Wt)return isNaN(p*n)||""===n?(d||e in t||S(e,n),function _addComplexStringPropTween(t,e,r,i,n,a,s){var o,u,h,l,f,c,d,p,_=new we(this._pt,t,e,0,1,pe,null,n),m=0,g=0;for(_.b=r,_.e=i,r+="",(d=~(i+="").indexOf("random("))&&(i=rb(i)),a&&(a(p=[r,i],t,e),r=p[0],i=p[1]),u=r.match(at)||[];o=at.exec(i);)l=o[0],f=i.substring(m,o.index),h?h=(h+1)%5:"rgba("===f.substr(-5)&&(h=1),l!==u[g++]&&(c=parseFloat(u[g-1])||0,_._pt={_next:_._pt,p:f||1===g?f:",",s:c,c:"="===l.charAt(1)?ma(c,l)-c:parseFloat(l)-c,m:h&&h<4?Math.round:0},m=at.lastIndex);return _.c=m<i.length?i.substring(m,i.length):"",_.fp=s,(st.test(i)||d)&&(_.e=0),this._pt=_}.call(this,t,e,p,n,_,h||Y.stringFilter,l)):(c=new we(this._pt,t,e,+p||0,n-(p||0),"boolean"==typeof d?de:fe,0,_),l&&(c.fp=l),u&&c.modifier(u,this,t),this._pt=c)},$t=function _initTween(t,e,r){var i,n,a,s,o,u,h,l,f,c,d,p,_,m=t.vars,g=m.ease,v=m.startAt,y=m.immediateRender,T=m.lazy,b=m.onUpdate,x=m.runBackwards,k=m.yoyoEase,O=m.keyframes,M=m.autoRevert,C=t._dur,P=t._startAt,S=t._targets,A=t.parent,D=A&&"nested"===A.data?A.vars.targets:S,z="auto"===t._overwrite&&!F,R=t.timeline,E=m.easeReverse||k;if(!R||O&&g||(g="none"),t._ease=jt(g,j.ease),t._rEase=E&&(jt(E)||t._ease),t._from=!R&&!!m.runBackwards,t._from&&(t.ratio=1),!R||O&&!m.stagger){if(p=(l=S[0]?ha(S[0]).harness:0)&&m[l.prop],i=xa(m,dt),P&&(P._zTime<0&&P.progress(1),e<0&&x&&y&&!M?P.render(-1,!0):P.revert(x&&C?ft:lt),P._lazy=0),v){if(Ca(t._startAt=te.set(S,ta({data:"isStart",overwrite:!1,parent:A,immediateRender:!0,lazy:!P&&w(T),startAt:null,delay:0,onUpdate:b&&function(){return At(t,"onUpdate")},stagger:0},v))),t._startAt._dp=0,t._startAt._sat=t,e<0&&(L||!y&&!M)&&t._startAt.revert(ft),y&&C&&e<=0&&r<=0)return void(e&&(t._zTime=e))}else if(x&&C&&!P)if(e&&(y=!1),a=ta({overwrite:!1,data:"isFromStart",lazy:y&&!P&&w(T),immediateRender:y,stagger:0,parent:A},i),p&&(a[l.prop]=p),Ca(t._startAt=te.set(S,a)),t._startAt._dp=0,t._startAt._sat=t,e<0&&(L?t._startAt.revert(ft):t._startAt.render(-1,!0)),t._zTime=e,y){if(!e)return}else _initTween(t._startAt,X,X);for(t._pt=t._ptCache=0,T=C&&w(T)||T&&!C,n=0;n<S.length;n++){if(h=(o=S[n])._gsap||ga(S)[n]._gsap,t._ptLookup[n]=c={},_t[h.id]&&pt.length&&oa(),d=D===S?n:D.indexOf(o),l&&!1!==(f=new l).init(o,p||i,t,d,D)&&(t._pt=s=new we(t._pt,o,f.name,0,1,f.render,f,0,f.priority),f._props.forEach(function(t){c[t]=s}),f.priority&&(u=1)),!l||p)for(a in i)mt[a]&&(f=cc(a,i,t,d,o,D))?f.priority&&(u=1):c[a]=s=Ht.call(t,o,a,"get",i[a],d,D,0,m.stringFilter);t._op&&t._op[n]&&t.kill(o,t._op[n]),z&&t._pt&&(Zt=t,I.killTweensOf(o,c,t.globalTime(e)),_=!t.parent,Zt=0),t._pt&&T&&(_t[h.id]=1)}u&&be(t),t._onInit&&t._onInit(t)}t._onUpdate=b,t._initted=(!t._op||t._pt)&&!_,O&&e<=0&&R.render(q,!0,!0)},Qt=function _parseFuncOrString(t,e,i,n,a){return s(t)?t.call(e,i,n,a):r(t)&&~t.indexOf("random(")?rb(t):t},Jt=Tt+"repeat,repeatDelay,yoyo,repeatRefresh,yoyoEase,easeReverse,autoRevert",Kt={};ja(Jt+",id,stagger,delay,duration,paused,scrollTrigger",function(t){return Kt[t]=1}),Jt=Jt.split(",");var te=function(E){function Tween(e,r,i,n){var a;"number"==typeof r&&(i.duration=r,r=i,i=null);var s,o,u,h,l,f,c,d,p=(a=E.call(this,n?r:ya(r))||this).vars,_=p.duration,m=p.delay,g=p.immediateRender,b=p.stagger,x=p.overwrite,k=p.keyframes,O=p.defaults,M=p.scrollTrigger,C=r.parent||I,P=(K(e)||J(e)?t(e[0]):"length"in r)?[e]:Pt(e);if(a._targets=P.length?ga(P):T("GSAP target "+e+" not found. https://gsap.com",!Y.nullTargetWarn)||[],a._ptLookup=[],a._overwrite=x,k||b||y(_)||y(m)){var S=(r=a.vars).easeReverse||r.yoyoEase;if((s=a.timeline=new Gt({data:"nested",defaults:O||{},targets:C&&"nested"===C.data?C.vars.targets:P})).kill(),s.parent=s._dp=_assertThisInitialized(a),s._start=0,b||y(_)||y(m)){if(h=P.length,c=b&&hb(b),v(b))for(l in b)~Jt.indexOf(l)&&((d=d||{})[l]=b[l]);for(o=0;o<h;o++)(u=xa(r,Kt)).stagger=0,S&&(u.easeReverse=S),d&&bt(u,d),f=P[o],u.duration=+Qt(_,_assertThisInitialized(a),o,f,P),u.delay=(+Qt(m,_assertThisInitialized(a),o,f,P)||0)-a._delay,!b&&1===h&&u.delay&&(a._delay=m=u.delay,a._start+=m,u.delay=0),s.to(f,u,c?c(o,f,P):0),s._ease=Bt.none;s.duration()?_=m=0:a.timeline=0}else if(k){ya(ta(s.vars.defaults,{ease:"none"})),s._ease=jt(k.ease||r.ease||"none");var A,D,z,R=0;if(K(k))k.forEach(function(t){return s.to(P,t,">")}),s.duration();else{for(l in u={},k)"ease"===l||"easeEach"===l||ic(l,k[l],u,k.easeEach);for(l in u)for(A=u[l].sort(function(t,e){return t.t-e.t}),o=R=0;o<A.length;o++)(z={ease:(D=A[o]).e,duration:(D.t-(o?A[o-1].t:0))/100*_})[l]=D.v,s.to(P,z,R),R+=z.duration;s.duration()<_&&s.to({},{duration:_-s.duration()})}}_||a.duration(_=s.duration())}else a.timeline=0;return!0!==x||F||(Zt=_assertThisInitialized(a),I.killTweensOf(P),Zt=0),Na(C,_assertThisInitialized(a),i),r.reversed&&a.reverse(),r.paused&&a.paused(!0),(g||!_&&!k&&a._start===la(C._time)&&w(g)&&function _hasNoPausedAncestors(t){return!t||t._ts&&_hasNoPausedAncestors(t.parent)}(_assertThisInitialized(a))&&"nested"!==C.data)&&(a._tTime=-X,a.render(Math.max(0,-m)||0)),M&&Oa(_assertThisInitialized(a),M),a}_inheritsLoose(Tween,E);var e=Tween.prototype;return e.render=function render(t,e,r){var i,n,a,s,o,u,h,l,f=this._time,c=this._tDur,d=this._dur,p=t<0,_=c-X<t&&!p?c:t<X?0:t;if(d){if(_!==this._tTime||!t||r||!this._initted&&this._tTime||this._startAt&&this._zTime<0!=p||this._lazy){if(i=_,l=this.timeline,this._repeat){if(s=d+this._rDelay,this._repeat<-1&&p)return this.totalTime(100*s+t,e,r);if(i=la(_%s),_===c?(a=this._repeat,i=d):(a=~~(o=la(_/s)))&&a===o?(i=d,a--):d<i&&(i=d),(u=this._yoyo&&1&a)&&(i=d-i),o=wt(this._tTime,s),i===f&&!r&&this._initted&&a===o)return this._tTime=_,this;a!==o&&this.vars.repeatRefresh&&!u&&!this._lock&&i!==s&&this._initted&&(this._lock=r=1,this.render(la(s*a),!0).invalidate()._lock=0)}if(!this._initted){if(Pa(this,p?t:i,r,e,_))return this._tTime=0,this;if(!(f===this._time||r&&this.vars.repeatRefresh&&a!==o))return this;if(d!==this._dur)return this.render(t,e,r)}if(this._rEase){var m=i<f;if(m!==this._inv){var g=m?f:d-f;this._inv=m,this._from&&(this.ratio=1-this.ratio),this._invRatio=this.ratio,this._invTime=f,this._invRecip=g?(m?-1:1)/g:0,this._invScale=m?-this.ratio:1-this.ratio,this._invEase=m?this._rEase:this._ease}this.ratio=h=this._invRatio+this._invScale*this._invEase((i-this._invTime)*this._invRecip)}else this.ratio=h=this._ease(i/d);if(this._from&&(this.ratio=h=1-h),this._tTime=_,this._time=i,!this._act&&this._ts&&(this._act=1,this._lazy=0),!f&&_&&!e&&!o&&(At(this,"onStart"),this._tTime!==_))return this;for(n=this._pt;n;)n.r(h,n.d),n=n._next;l&&l.render(t<0?t:l._dur*l._ease(i/this._dur),e,r)||this._startAt&&(this._zTime=t),this._onUpdate&&!e&&(p&&Fa(this,t,0,r),At(this,"onUpdate")),this._repeat&&a!==o&&this.vars.onRepeat&&!e&&this.parent&&At(this,"onRepeat"),_!==this._tDur&&_||this._tTime!==_||(p&&!this._onUpdate&&Fa(this,t,0,!0),!t&&d||!(_===this._tDur&&0<this._ts||!_&&this._ts<0)||Ca(this,1),e||p&&!f||!(_||f||u)||(At(this,_===c?"onComplete":"onReverseComplete",!0),!this._prom||_<c&&0<this.timeScale()||this._prom()))}}else!function _renderZeroDurationTween(t,e,r,i){var n,a,s,o=t.ratio,u=e<0||!e&&(!t._start&&function _parentPlayheadIsBeforeStart(t){var e=t.parent;return e&&e._ts&&e._initted&&!e._lock&&(e.rawTime()<0||_parentPlayheadIsBeforeStart(e))}(t)&&(t._initted||!xt(t))||(t._ts<0||t._dp._ts<0)&&!xt(t))?0:1,h=t._rDelay,l=0;if(h&&t._repeat&&(l=Mt(0,t._tDur,e),a=wt(l,h),t._yoyo&&1&a&&(u=1-u),a!==wt(t._tTime,h)&&(o=1-u,t.vars.repeatRefresh&&t._initted&&t.invalidate())),u!==o||L||i||t._zTime===X||!e&&t._zTime){if(!t._initted&&Pa(t,e,i,r,l))return;for(s=t._zTime,t._zTime=e||(r?X:0),r=r||e&&!s,t.ratio=u,t._from&&(u=1-u),t._time=0,t._tTime=l,n=t._pt;n;)n.r(u,n.d),n=n._next;e<0&&Fa(t,e,0,!0),t._onUpdate&&!r&&At(t,"onUpdate"),l&&t._repeat&&!r&&t.parent&&At(t,"onRepeat"),(e>=t._tDur||e<0)&&t.ratio===u&&(u&&Ca(t,1),r||L||(At(t,u?"onComplete":"onReverseComplete",!0),t._prom&&t._prom()))}else t._zTime||(t._zTime=e)}(this,t,e,r);return this},e.targets=function targets(){return this._targets},e.invalidate=function invalidate(t){return t&&this.vars.runBackwards||(this._startAt=0),this._pt=this._op=this._onUpdate=this._lazy=this.ratio=0,this._ptLookup=[],this.timeline&&this.timeline.invalidate(t),E.prototype.invalidate.call(this,t)},e.resetTo=function resetTo(t,e,r,i,n){d||Lt.wake(),this._ts||this.play();var a,s=Math.min(this._dur,(this._dp._time-this._start)*this._ts);return this._initted||$t(this,s),a=this._ease(s/this._dur),function _updatePropTweens(t,e,r,i,n,a,s,o){var u,h,l,f,c=(t._pt&&t._ptCache||(t._ptCache={}))[e];if(!c)for(c=t._ptCache[e]=[],l=t._ptLookup,f=t._targets.length;f--;){if((u=l[f][e])&&u.d&&u.d._pt)for(u=u.d._pt;u&&u.p!==e&&u.fp!==e;)u=u._next;if(!u)return Wt=1,t.vars[e]="+=0",$t(t,s),Wt=0,o?T(e+" not eligible for reset. Try splitting into individual properties"):1;c.push(u)}for(f=c.length;f--;)(u=(h=c[f])._pt||h).s=!i&&0!==i||n?u.s+(i||0)+a*u.c:i,u.c=r-u.s,h.e&&(h.e=ka(r)+_a(h.e)),h.b&&(h.b=u.s+_a(h.b))}(this,t,e,r,i,a,s,n)?this.resetTo(t,e,r,i,1):(La(this,0),this.parent||Aa(this._dp,this,"_first","_last",this._dp._sort?"_start":0),this.render(0))},e.kill=function kill(t,e){if(void 0===e&&(e="all"),!(t||e&&"all"!==e))return this._lazy=this._pt=0,this.parent?wb(this):this.scrollTrigger&&this.scrollTrigger.kill(!!L),this;if(this.timeline){var i=this.timeline.totalDuration();return this.timeline.killTweensOf(t,e,Zt&&!0!==Zt.vars.overwrite)._first||wb(this),this.parent&&i!==this.timeline.totalDuration()&&Ua(this,this._dur*this.timeline._tDur/i,0,1),this}var n,a,s,o,u,h,l,f=this._targets,c=t?Pt(t):f,d=this._ptLookup,p=this._pt;if((!e||"all"===e)&&function _arraysMatch(t,e){for(var r=t.length,i=r===e.length;i&&r--&&t[r]===e[r];);return r<0}(f,c))return"all"===e&&(this._pt=0),wb(this);for(n=this._op=this._op||[],"all"!==e&&(r(e)&&(u={},ja(e,function(t){return u[t]=1}),e=u),e=function _addAliasesToVars(t,e){var r,i,n,a,s=t[0]?ha(t[0]).harness:0,o=s&&s.aliases;if(!o)return e;for(i in r=bt({},e),o)if(i in r)for(n=(a=o[i].split(",")).length;n--;)r[a[n]]=r[i];return r}(f,e)),l=f.length;l--;)if(~c.indexOf(f[l]))for(u in a=d[l],"all"===e?(n[l]=e,o=a,s={}):(s=n[l]=n[l]||{},o=e),o)(h=a&&a[u])&&("kill"in h.d&&!0!==h.d.kill(u)||Ba(this,h,"_pt"),delete a[u]),"all"!==s&&(s[u]=1);return this._initted&&!this._pt&&p&&wb(this),this},Tween.to=function to(t,e,r){return new Tween(t,e,r)},Tween.from=function from(t,e){return Ya(1,arguments)},Tween.delayedCall=function delayedCall(t,e,r,i){return new Tween(e,0,{immediateRender:!1,lazy:!1,overwrite:!1,delay:t,onComplete:e,onReverseComplete:e,onCompleteParams:r,onReverseCompleteParams:r,callbackScope:i})},Tween.fromTo=function fromTo(t,e,r){return Ya(2,arguments)},Tween.set=function set(t,e){return e.duration=0,e.repeatDelay||(e.repeat=0),new Tween(t,e)},Tween.killTweensOf=function killTweensOf(t,e,r){return I.killTweensOf(t,e,r)},Tween}(Xt);ta(te.prototype,{_targets:[],_lazy:0,_startAt:0,_op:0,_onInit:0}),ja("staggerTo,staggerFrom,staggerFromTo",function(r){te[r]=function(){var t=new Gt,e=Ct.call(arguments,0);return e.splice("staggerFromTo"===r?5:4,0,0),t[r].apply(t,e)}});function qc(t,e,r){return t.setAttribute(e,r)}function yc(t,e,r,i){i.mSet(t,e,i.m.call(i.tween,r,i.mt),i)}var ie=function _setterPlain(t,e,r){return t[e]=r},ae=function _setterFunc(t,e,r){return t[e](r)},se=function _setterFuncWithParam(t,e,r,i){return t[e](i.fp,r)},ue=function _getSetter(t,e){return s(t[e])?ae:u(t[e])&&t.setAttribute?qc:ie},fe=function _renderPlain(t,e){return e.set(e.t,e.p,Math.round(1e6*(e.s+e.c*t))/1e6,e)},de=function _renderBoolean(t,e){return e.set(e.t,e.p,!!(e.s+e.c*t),e)},pe=function _renderComplexString(t,e){var r=e._pt,i="";if(!t&&e.b)i=e.b;else if(1===t&&e.e)i=e.e;else{for(;r;)i=r.p+(r.m?r.m(r.s+r.c*t):Math.round(1e4*(r.s+r.c*t))/1e4)+i,r=r._next;i+=e.c}e.set(e.t,e.p,i,e)},_e=function _renderPropTweens(t,e){for(var r=e._pt;r;)r.r(t,r.d),r=r._next},ve=function _addPluginModifier(t,e,r,i){for(var n,a=this._pt;a;)n=a._next,a.p===i&&a.modifier(t,e,r),a=n},Te=function _killPropTweensOf(t){for(var e,r,i=this._pt;i;)r=i._next,i.p===t&&!i.op||i.op===t?Ba(this,i,"_pt"):i.dep||(e=1),i=r;return!e},be=function _sortPropTweensByPriority(t){for(var e,r,i,n,a=t._pt;a;){for(e=a._next,r=i;r&&r.pr>a.pr;)r=r._next;(a._prev=r?r._prev:n)?a._prev._next=a:i=a,(a._next=r)?r._prev=a:n=a,a=e}t._pt=i},we=(PropTween.prototype.modifier=function modifier(t,e,r){this.mSet=this.mSet||this.set,this.set=yc,this.m=t,this.mt=r,this.tween=e},PropTween);function PropTween(t,e,r,i,n,a,s,o,u){this.t=e,this.s=i,this.c=n,this.p=r,this.r=a||fe,this.d=s||this,this.set=o||ie,this.pr=u||0,(this._next=t)&&(t._prev=this)}ja(Tt+"parent,duration,ease,delay,overwrite,runBackwards,startAt,yoyo,immediateRender,repeat,repeatDelay,data,paused,reversed,lazy,callbackScope,stringFilter,id,yoyoEase,stagger,inherit,repeatRefresh,keyframes,autoRevert,scrollTrigger,easeReverse",function(t){return dt[t]=1}),ht.TweenMax=ht.TweenLite=te,ht.TimelineLite=ht.TimelineMax=Gt,I=new Gt({sortChildren:!1,defaults:j,autoRemoveChildren:!0,id:"root",smoothChildTiming:!0}),Y.stringFilter=Ib;function Gc(t){return(Oe[t]||Me).map(function(t){return t()})}function Hc(){var t=Date.now(),o=[];2<t-Ce&&(Gc("matchMediaInit"),ke.forEach(function(t){var e,r,i,n,a=t.queries,s=t.conditions;for(r in a)(e=h.matchMedia(a[r]).matches)&&(i=1),e!==s[r]&&(s[r]=e,n=1);n&&(t.revert(),i&&o.push(t))}),Gc("matchMediaRevert"),o.forEach(function(e){return e.onMatch(e,function(t){return e.add(null,t)})}),Ce=t,Gc("matchMedia"))}var xe,ke=[],Oe={},Me=[],Ce=0,Pe=0,Se=((xe=Context.prototype).add=function add(t,i,n){function Lw(){var t,e=l,r=a.selector;return e&&e!==a&&e.data.push(a),n&&(a.selector=fb(n)),l=a,t=i.apply(a,arguments),s(t)&&a._r.push(t),l=e,a.selector=r,a.isReverted=!1,t}s(t)&&(n=i,i=t,t=s);var a=this;return a.last=Lw,t===s?Lw(a,function(t){return a.add(null,t)}):t?a[t]=Lw:Lw},xe.ignore=function ignore(t){var e=l;l=null,t(this),l=e},xe.getTweens=function getTweens(){var e=[];return this.data.forEach(function(t){return t instanceof Context?e.push.apply(e,t.getTweens()):t instanceof te&&!(t.parent&&"nested"===t.parent.data)&&e.push(t)}),e},xe.clear=function clear(){this._r.length=this.data.length=0},xe.kill=function kill(i,t){var n=this;if(i?function(){for(var t,e=n.getTweens(),r=n.data.length;r--;)"isFlip"===(t=n.data[r]).data&&(t.revert(),t.getChildren(!0,!0,!1).forEach(function(t){return e.splice(e.indexOf(t),1)}));for(e.map(function(t){return{g:t._dur||t._delay||t._sat&&!t._sat.vars.immediateRender?t.globalTime(0):-1/0,t:t}}).sort(function(t,e){return e.g-t.g||-1/0}).forEach(function(t){return t.t.revert(i)}),r=n.data.length;r--;)(t=n.data[r])instanceof Gt?"nested"!==t.data&&(t.scrollTrigger&&t.scrollTrigger.revert(),t.kill()):t instanceof te||!t.revert||t.revert(i);n._r.forEach(function(t){return t(i,n)}),n.isReverted=!0}():this.data.forEach(function(t){return t.kill&&t.kill()}),this.clear(),t){for(var e=ke.length;e--;)ke[e].id===this.id&&ke.splice(e,1);this._mqs&&this._mqs.forEach(function(t){return t.removeListener?t.removeListener(Hc):t.removeEventListener("change",Hc)}),this._mqs=null}},xe.revert=function revert(t){this.kill(t||{})},Context);function Context(t,e){this.selector=e&&fb(e),this.data=[],this._r=[],this.isReverted=!1,this.id=Pe++,t&&this.add(t)}var De,Re=((De=MatchMedia.prototype).add=function add(t,e,r){v(t)||(t={matches:t});var i,n,a,s=new Se(0,r||this.scope),o=s.conditions={};for(n in l&&!s.selector&&(s.selector=l.selector),this.contexts.push(s),e=s.add("onMatch",e),s.queries=t)"all"===n?a=1:(i=h.matchMedia(t[n]))&&(ke.indexOf(s)<0&&ke.push(s),(o[n]=i.matches)&&(a=1),i.addListener?i.addListener(Hc):i.addEventListener("change",Hc),(s._mqs||(s._mqs=[])).push(i));return a&&e(s,function(t){return s.add(null,t)}),this},De.revert=function revert(t){this.kill(t||{})},De.kill=function kill(e){this.contexts.forEach(function(t){return t.kill(e,!0)})},MatchMedia);function MatchMedia(t){this.contexts=[],this.scope=t,l&&l.data.push(this)}var Ee={registerPlugin:function registerPlugin(){for(var t=arguments.length,e=new Array(t),r=0;r<t;r++)e[r]=arguments[r];e.forEach(function(t){return zb(t)})},timeline:function timeline(t){return new Gt(t)},getTweensOf:function getTweensOf(t,e){return I.getTweensOf(t,e)},getProperty:function getProperty(i,t,e,n){r(i)&&(i=Pt(i)[0]);var a=ha(i||{}).get,s=e?sa:ra;return"native"===e&&(e=""),i?t?s((mt[t]&&mt[t].get||a)(i,t,e,n)):function(t,e,r){return s((mt[t]&&mt[t].get||a)(i,t,e,r))}:i},quickSetter:function quickSetter(r,e,i){if(1<(r=Pt(r)).length){var n=r.map(function(t){return Fe.quickSetter(t,e,i)}),a=n.length;return function(t){for(var e=a;e--;)n[e](t)}}r=r[0]||{};var s=mt[e],o=ha(r),u=o.harness&&(o.harness.aliases||{})[e]||e,h=s?function(t){var e=new s;c._pt=0,e.init(r,i?t+i:t,c,0,[r]),e.render(1,e),c._pt&&_e(1,c)}:o.set(r,u);return s?h:function(t){return h(r,u,i?t+i:t,o,1)}},quickTo:function quickTo(t,i,e){function ey(t,e,r){return n.resetTo(i,t,e,r)}var r,n=Fe.to(t,ta(((r={})[i]="+=0.1",r.paused=!0,r.stagger=0,r),e||{}));return ey.tween=n,ey},isTweening:function isTweening(t){return 0<I.getTweensOf(t,!0).length},defaults:function defaults(t){return t&&t.ease&&(t.ease=jt(t.ease,j.ease)),wa(j,t||{})},config:function config(t){return wa(Y,t||{})},registerEffect:function registerEffect(t){var i=t.name,n=t.effect,e=t.plugins,a=t.defaults,r=t.extendTimeline;(e||"").split(",").forEach(function(t){return t&&!mt[t]&&!ht[t]&&T(i+" effect requires "+t+" plugin.")}),gt[i]=function(t,e,r){return n(Pt(t),ta(e||{},a),r)},r&&(Gt.prototype[i]=function(t,e,r){return this.add(gt[i](t,v(e)?e:(r=e)&&{},this),r)})},registerEase:function registerEase(t,e){Bt[t]=jt(e)},parseEase:function parseEase(t,e){return arguments.length?jt(t,e):Bt},getById:function getById(t){return I.getById(t)},exportRoot:function exportRoot(t,e){void 0===t&&(t={});var r,i,n=new Gt(t);for(n.smoothChildTiming=w(t.smoothChildTiming),I.remove(n),n._dp=0,n._time=n._tTime=I._time,r=I._first;r;)i=r._next,!e&&!r._dur&&r instanceof te&&r.vars.onComplete===r._targets[0]||Na(n,r,r._start-r._delay),r=i;return Na(I,n,0),n},context:function context(t,e){return t?new Se(t,e):l},matchMedia:function matchMedia(t){return new Re(t)},matchMediaRefresh:function matchMediaRefresh(){return ke.forEach(function(t){var e,r,i=t.conditions;for(r in i)i[r]&&(i[r]=!1,e=1);e&&t.revert()})||Hc()},addEventListener:function addEventListener(t,e){var r=Oe[t]||(Oe[t]=[]);~r.indexOf(e)||r.push(e)},removeEventListener:function removeEventListener(t,e){var r=Oe[t],i=r&&r.indexOf(e);0<=i&&r.splice(i,1)},utils:{wrap:function wrap(e,t,r){var i=t-e;return K(e)?ob(e,wrap(0,e.length),t):Za(r,function(t){return(i+(t-e)%i)%i+e})},wrapYoyo:function wrapYoyo(e,t,r){var i=t-e,n=2*i;return K(e)?ob(e,wrapYoyo(0,e.length-1),t):Za(r,function(t){return e+(i<(t=(n+(t-e)%n)%n||0)?n-t:t)})},distribute:hb,random:kb,snap:jb,normalize:function normalize(t,e,r){return St(t,e,0,1,r)},getUnit:_a,clamp:function clamp(e,r,t){return Za(t,function(t){return Mt(e,r,t)})},splitColor:Db,toArray:Pt,selector:fb,mapRange:St,pipe:function pipe(){for(var t=arguments.length,e=new Array(t),r=0;r<t;r++)e[r]=arguments[r];return function(t){return e.reduce(function(t,e){return e(t)},t)}},unitize:function unitize(e,r){return function(t){return e(parseFloat(t))+(r||_a(t))}},interpolate:function interpolate(e,i,t,n){var a=isNaN(e+i)?0:function(t){return(1-t)*e+t*i};if(!a){var s,o,u,h,l,f=r(e),c={};if(!0===t&&(n=1)&&(t=null),f)e={p:e},i={p:i};else if(K(e)&&!K(i)){for(u=[],h=e.length,l=h-2,o=1;o<h;o++)u.push(interpolate(e[o-1],e[o]));h--,a=function func(t){t*=h;var e=Math.min(l,~~t);return u[e](t-e)},t=i}else n||(e=bt(K(e)?[]:{},e));if(!u){for(s in i)Ht.call(c,e,s,"get",i[s]);a=function func(t){return _e(t,c)||(f?e.p:e)}}}return Za(t,a)},shuffle:gb},install:R,effects:gt,ticker:Lt,updateRoot:Gt.updateRoot,plugins:mt,globalTimeline:I,core:{PropTween:we,globals:U,Tween:te,Timeline:Gt,Animation:Xt,getCache:ha,_removeLinkedListItem:Ba,reverting:function reverting(){return L},context:function context(t){return t&&l&&(l.data.push(t),t._ctx=l),l},suppressOverwrites:function suppressOverwrites(t){return F=t}}};ja("to,from,fromTo,delayedCall,set,killTweensOf",function(t){return Ee[t]=te[t]}),Lt.add(Gt.updateRoot),c=Ee.to({},{duration:0});function Lc(t,e){for(var r=t._pt;r&&r.p!==e&&r.op!==e&&r.fp!==e;)r=r._next;return r}function Nc(t,a){return{name:t,headless:1,rawVars:1,init:function init(t,n,e){e._onInit=function(t){var e,i;if(r(n)&&(e={},ja(n,function(t){return e[t]=1}),n=e),a){for(i in e={},n)e[i]=a(n[i]);n=e}!function _addModifiers(t,e){var r,i,n,a=t._targets;for(r in e)for(i=a.length;i--;)(n=(n=t._ptLookup[i][r])&&n.d)&&(n._pt&&(n=Lc(n,r)),n&&n.modifier&&n.modifier(e[r],t,a[i],r))}(t,n)}}}}var Fe=Ee.registerPlugin({name:"attr",init:function init(t,e,r,i,n){var a,s,o;for(a in this.tween=r,e)o=t.getAttribute(a)||"",(s=this.add(t,"setAttribute",(o||0)+"",e[a],i,n,0,0,a)).op=a,s.b=o,this._props.push(a)},render:function render(t,e){for(var r=e._pt;r;)L?r.set(r.t,r.p,r.b,r):r.r(t,r.d),r=r._next}},{name:"endArray",headless:1,init:function init(t,e){for(var r=e.length;r--;)this.add(t,r,t[r]||0,e[r],0,0,0,0,0,1)}},Nc("roundProps",ib),Nc("modifiers"),Nc("snap",jb))||Ee;te.version=Gt.version=Fe.version="3.15.1",o=1,x()&&It();function xd(t,e){return e.set(e.t,e.p,Math.round(1e4*(e.s+e.c*t))/1e4+e.u,e)}function yd(t,e){return e.set(e.t,e.p,1===t?e.e:Math.round(1e4*(e.s+e.c*t))/1e4+e.u,e)}function zd(t,e){return e.set(e.t,e.p,t?Math.round(1e4*(e.s+e.c*t))/1e4+e.u:e.b,e)}function Ad(t,e){return e.set(e.t,e.p,1===t?e.e:t?Math.round(1e4*(e.s+e.c*t))/1e4+e.u:e.b,e)}function Bd(t,e){var r=e.s+e.c*t;e.set(e.t,e.p,~~(r+(r<0?-.5:.5))+e.u,e)}function Cd(t,e){return e.set(e.t,e.p,t?e.e:e.b,e)}function Dd(t,e){return e.set(e.t,e.p,1!==t?e.b:e.e,e)}function Ed(t,e,r){return t.style[e]=r}function Fd(t,e,r){return t.style.setProperty(e,r)}function Gd(t,e,r){return t._gsap[e]=r}function Hd(t,e,r){return t._gsap.scaleX=t._gsap.scaleY=r}function Id(t,e,r,i,n){var a=t._gsap;a.scaleX=a.scaleY=r,a.renderTransform(n,a)}function Jd(t,e,r,i,n){var a=t._gsap;a[e]=r,a.renderTransform(n,a)}function Md(t,e){var r=this,i=this.target,n=i.style,a=i._gsap;if(t in ur&&n){if(this.tfm=this.tfm||{},"transform"===t)return _r.transform.split(",").forEach(function(t){return Md.call(r,t,e)});if(~(t=_r[t]||t).indexOf(",")?t.split(",").forEach(function(t){return r.tfm[t]=wr(i,t)}):this.tfm[t]=a.x?a[t]:wr(i,t),t===gr&&(this.tfm.zOrigin=a.zOrigin),0<=this.props.indexOf(mr))return;a.svg&&(this.svgo=i.getAttribute("data-svg-origin"),this.props.push(gr,e,"")),t=mr}(n||e)&&this.props.push(t,e,n[t])}function Nd(t){t.translate&&(t.removeProperty("translate"),t.removeProperty("scale"),t.removeProperty("rotate"))}function Od(){var t,e,r=this.props,i=this.target,n=i.style,a=i._gsap;for(t=0;t<r.length;t+=3)r[t+1]?2===r[t+1]?i[r[t]](r[t+2]):i[r[t]]=r[t+2]:r[t+2]?n[r[t]]=r[t+2]:n.removeProperty("--"===r[t].substr(0,2)?r[t]:r[t].replace(cr,"-$1").toLowerCase());if(this.tfm){for(e in this.tfm)a[e]=this.tfm[e];a.svg&&(a.renderTransform(),i.setAttribute("data-svg-origin",this.svgo||"")),(t=je())&&t.isStart||n[mr]||(Nd(n),a.zOrigin&&n[gr]&&(n[gr]+=" "+a.zOrigin+"px",a.zOrigin=0,a.renderTransform()),a.uncache=1)}}function Pd(t,e){var r={target:t,props:[],revert:Od,save:Md};return t._gsap||Fe.core.getCache(t),e&&t.style&&t.nodeType&&e.split(",").forEach(function(t){return r.save(t)}),r}function Rd(t,e){var r=Ie.createElementNS?Ie.createElementNS((e||"http://www.w3.org/1999/xhtml").replace(/^https/,"http"),t):Ie.createElement(t);return r&&r.style?r:Ie.createElement(t)}function Sd(t,e,r){var i=getComputedStyle(t);return i[e]||i.getPropertyValue(e.replace(cr,"-$1").toLowerCase())||i.getPropertyValue(e)||!r&&Sd(t,yr(e)||e,1)||""}function Vd(){(function _windowExists(){return"undefined"!=typeof window})()&&window.document&&(Le=window,Ie=Le.document,Be=Ie.documentElement,Ue=Rd("div")||{style:{}},Rd("div"),mr=yr(mr),gr=mr+"Origin",Ue.style.cssText="border-width:0;line-height:0;position:absolute;padding:0",Ve=!!yr("perspective"),je=Fe.core.reverting,Ne=1)}function Wd(t){var e,r=t.ownerSVGElement,i=Rd("svg",r&&r.getAttribute("xmlns")||"http://www.w3.org/2000/svg"),n=t.cloneNode(!0);n.style.display="block",i.appendChild(n),Be.appendChild(i);try{e=n.getBBox()}catch(t){}return i.removeChild(n),Be.removeChild(i),e}function Xd(t,e){for(var r=e.length;r--;)if(t.hasAttribute(e[r]))return t.getAttribute(e[r])}function Yd(e){var r,i;try{r=e.getBBox()}catch(t){r=Wd(e),i=1}return r&&(r.width||r.height)||i||(r=Wd(e)),!r||r.width||r.x||r.y?r:{x:+Xd(e,["x","cx","x1"])||0,y:+Xd(e,["y","cy","y1"])||0,width:0,height:0}}function Zd(t){return!(!t.getCTM||t.parentNode&&!t.ownerSVGElement||!Yd(t))}function $d(t,e){if(e){var r,i=t.style;e in ur&&e!==gr&&(e=mr),i.removeProperty?("ms"!==(r=e.substr(0,2))&&"webkit"!==e.substr(0,6)||(e="-"+e),i.removeProperty("--"===r?e:e.replace(cr,"-$1").toLowerCase())):i.removeAttribute(e)}}function _d(t,e,r,i,n,a){var s=new we(t._pt,e,r,0,1,a?Dd:Cd);return(t._pt=s).b=i,s.e=n,t._props.push(r),s}function ce(t,e,r,i){var n,a,s,o,u=parseFloat(r)||0,h=(r+"").trim().substr((u+"").length)||"px",l=Ue.style,f=dr.test(e),c="svg"===t.tagName.toLowerCase(),d=(c?"client":"offset")+(f?"Width":"Height"),p="px"===i,_="%"===i;if(i===h||!u||Tr[i]||Tr[h])return u;if("px"===h||p||(u=ce(t,e,r,"px")),o=t.getCTM&&Zd(t),(_||"%"===h)&&(ur[e]||~e.indexOf("adius")))return n=o?t.getBBox()[f?"width":"height"]:t[d],ka(_?u/n*100:u/100*n);if(l[f?"width":"height"]=100+(p?h:i),a="rem"!==i&&~e.indexOf("adius")||"em"===i&&t.appendChild&&!c?t:t.parentNode,o&&(a=(t.ownerSVGElement||{}).parentNode),a&&a!==Ie&&a.appendChild||(a=Ie.body),(s=a._gsap)&&_&&s.width&&f&&s.time===Lt.time&&!s.uncache)return ka(u/s.width*100);if(!_||"height"!==e&&"width"!==e)!_&&"%"!==h||br[Sd(a,"display")]||(l.position=Sd(t,"position")),a===t&&(l.position="static"),a.appendChild(Ue),n=Ue[d],a.removeChild(Ue),l.position="absolute";else{var m=t.style[e];t.style[e]=100+i,n=t[d],m?t.style[e]=m:$d(t,e)}return f&&_&&((s=ha(a)).time=Lt.time,s.width=a[d]),ka(p?n*u/100:n&&u?100/n*u:0)}function ee(t,e,r,i){if(!r||"none"===r){var n=yr(e,t,1),a=n&&Sd(t,n,1);a&&a!==r?(e=n,r=a):"borderColor"===e&&(r=Sd(t,"borderTopColor"))}var s,o,u,h,l,f,c,d,p,_,m,g=new we(this._pt,t.style,e,0,1,pe),v=0,y=0;if(g.b=r,g.e=i,r+="","var(--"===(i+="").substring(0,6)&&(i=Sd(t,i.substring(4,i.indexOf(")")))),"auto"===i&&(f=t.style[e],t.style[e]=i,i=Sd(t,e)||i,f?t.style[e]=f:$d(t,e)),Ib(s=[r,i]),i=s[1],u=(r=s[0]).match(nt)||[],(i.match(nt)||[]).length){for(;o=nt.exec(i);)c=o[0],p=i.substring(v,o.index),l?l=(l+1)%5:"rgba("!==p.substr(-5)&&"hsla("!==p.substr(-5)||(l=1),c!==(f=u[y++]||"")&&(h=parseFloat(f)||0,m=f.substr((h+"").length),"="===c.charAt(1)&&(c=ma(h,c)+m),d=parseFloat(c),_=c.substr((d+"").length),v=nt.lastIndex-_.length,_||(_=_||Y.units[e]||m,v===i.length&&(i+=_,g.e+=_)),m!==_&&(h=ce(t,e,f,_)||0),g._pt={_next:g._pt,p:p||1===y?p:",",s:h,c:d-h,m:l&&l<4||"zIndex"===e?Math.round:0});g.c=v<i.length?i.substring(v,i.length):""}else g.r="display"===e&&"none"===i?Dd:Cd;return st.test(i)&&(g.e=0),this._pt=g}function ge(t){var e=t.split(" "),r=e[0],i=e[1]||"50%";return"top"!==r&&"bottom"!==r&&"left"!==i&&"right"!==i||(t=r,r=i,i=t),e[0]=xr[r]||r,e[1]=xr[i]||i,e.join(" ")}function he(t,e){if(e.tween&&e.tween._time===e.tween._dur){var r,i,n,a=e.t,s=a.style,o=e.u,u=a._gsap;if("all"===o||!0===o)s.cssText="",i=1;else for(n=(o=o.split(",")).length;-1<--n;)r=o[n],ur[r]&&(i=1,r="transformOrigin"===r?gr:mr),$d(a,r);i&&($d(a,mr),u&&(u.svg&&a.removeAttribute("transform"),s.scale=s.rotate=s.translate="none",Cr(a,1),u.uncache=1,Nd(s)))}}function le(t){return"matrix(1, 0, 0, 1, 0, 0)"===t||"none"===t||!t}function me(t){var e=Sd(t,mr);return le(e)?Or:e.substr(7).match(it).map(ka)}function ne(t,e){var r,i,n,a,s=t._gsap||ha(t),o=t.style,u=me(t);return s.svg&&t.getAttribute("transform")?"1,0,0,1,0,0"===(u=[(n=t.transform.baseVal.consolidate().matrix).a,n.b,n.c,n.d,n.e,n.f]).join(",")?Or:u:(u!==Or||t.offsetParent||t===Be||s.svg||(n=o.display,o.display="block",(r=t.parentNode)&&(t.offsetParent||t.getBoundingClientRect().width)||(a=1,i=t.nextElementSibling,Be.appendChild(t)),u=me(t),n?o.display=n:$d(t,"display"),a&&(i?r.insertBefore(t,i):r?r.appendChild(t):Be.removeChild(t))),e&&6<u.length?[u[0],u[1],u[4],u[5],u[12],u[13]]:u)}function oe(t,e,r,i,n,a){var s,o,u,h=t._gsap,l=n||ne(t,!0),f=h.xOrigin||0,c=h.yOrigin||0,d=h.xOffset||0,p=h.yOffset||0,_=l[0],m=l[1],g=l[2],v=l[3],y=l[4],T=l[5],b=e.split(" "),w=parseFloat(b[0])||0,x=parseFloat(b[1])||0;r?l!==Or&&(o=_*v-m*g)&&(u=w*(-m/o)+x*(_/o)-(_*T-m*y)/o,w=w*(v/o)+x*(-g/o)+(g*T-v*y)/o,x=u):(w=(s=Yd(t)).x+(~b[0].indexOf("%")?w/100*s.width:w),x=s.y+(~(b[1]||b[0]).indexOf("%")?x/100*s.height:x)),i||!1!==i&&h.smooth?(y=w-f,T=x-c,h.xOffset=d+(y*_+T*g)-y,h.yOffset=p+(y*m+T*v)-T):h.xOffset=h.yOffset=0,h.xOrigin=w,h.yOrigin=x,h.smooth=!!i,h.origin=e,h.originIsAbsolute=!!r,t.style[gr]="0px 0px",a&&(_d(a,h,"xOrigin",f,w),_d(a,h,"yOrigin",c,x),_d(a,h,"xOffset",d,h.xOffset),_d(a,h,"yOffset",p,h.yOffset)),t.setAttribute("data-svg-origin",w+" "+x)}function re(t,e,r){var i=_a(e);return ka(parseFloat(e)+parseFloat(ce(t,"x",r+"px",i)))+i}function ye(t,e,i,n,a){var s,o,u=360,h=r(a),l=parseFloat(a)*(h&&~a.indexOf("rad")?hr:1)-n,f=n+l+"deg";return h&&("short"===(s=a.split("_")[1])&&(l%=u)!==l%180&&(l+=l<0?u:-u),"cw"===s&&l<0?l=(l+36e9)%u-~~(l/u)*u:"ccw"===s&&0<l&&(l=(l-36e9)%u-~~(l/u)*u)),t._pt=o=new we(t._pt,e,i,n,l,yd),o.e=f,o.u="deg",t._props.push(i),o}function ze(t,e){for(var r in e)t[r]=e[r];return t}function Ae(t,e,r){var i,n,a,s,o,u,h,l=ze({},r._gsap),f=r.style;for(n in l.svg?(a=r.getAttribute("transform"),r.setAttribute("transform",""),f[mr]=e,i=Cr(r,1),$d(r,mr),r.setAttribute("transform",a)):(a=getComputedStyle(r)[mr],f[mr]=e,i=Cr(r,1),f[mr]=a),ur)(a=l[n])!==(s=i[n])&&"perspective,force3D,transformOrigin,svgOrigin".indexOf(n)<0&&(o=_a(a)!==(h=_a(s))?ce(r,n,a,h):parseFloat(a),u=parseFloat(s),t._pt=new we(t._pt,i,n,o,u-o,xd),t._pt.u=h||0,t._props.push(n));ze(i,l)}var Le,Ie,Be,Ne,Ue,Ye,je,Ve,qe=Bt.Power0,Xe=Bt.Power1,Ge=Bt.Power2,Ze=Bt.Power3,We=Bt.Power4,He=Bt.Linear,$e=Bt.Quad,Qe=Bt.Cubic,Je=Bt.Quart,Ke=Bt.Quint,tr=Bt.Strong,er=Bt.Elastic,rr=Bt.Back,ir=Bt.SteppedEase,nr=Bt.Bounce,ar=Bt.Sine,sr=Bt.Expo,or=Bt.Circ,ur={},hr=180/Math.PI,lr=Math.PI/180,fr=Math.atan2,cr=/([A-Z])/g,dr=/(left|right|width|margin|padding|x)/i,pr=/[\s,\(]\S/,_r={autoAlpha:"opacity,visibility",scale:"scaleX,scaleY",alpha:"opacity"},mr="transform",gr=mr+"Origin",vr="O,Moz,ms,Ms,Webkit".split(","),yr=function _checkPropPrefix(t,e,r){var i=(e||Ue).style,n=5;if(t in i&&!r)return t;for(t=t.charAt(0).toUpperCase()+t.substr(1);n--&&!(vr[n]+t in i););return n<0?null:(3===n?"ms":0<=n?vr[n]:"")+t},Tr={deg:1,rad:1,turn:1},br={grid:1,flex:1},wr=function _get(t,e,r,i){var n;return Ne||Vd(),e in _r&&"transform"!==e&&~(e=_r[e]).indexOf(",")&&(e=e.split(",")[0]),ur[e]&&"transform"!==e?(n=Cr(t,i),n="transformOrigin"!==e?n[e]:n.svg?n.origin:Pr(Sd(t,gr))+" "+n.zOrigin+"px"):(n=t.style[e])&&"auto"!==n&&!i&&!~(n+"").indexOf("calc(")||(n=kr[e]&&kr[e](t,e,r)||Sd(t,e)||ia(t,e)||("opacity"===e?1:0)),r&&!~(n+"").trim().indexOf(" ")?ce(t,e,n,r)+r:n},xr={top:"0%",bottom:"100%",left:"0%",right:"100%",center:"50%"},kr={clearProps:function clearProps(t,e,r,i,n){if("isFromStart"!==n.data){var a=t._pt=new we(t._pt,e,r,0,0,he);return a.u=i,a.pr=-10,a.tween=n,t._props.push(r),1}}},Or=[1,0,0,1,0,0],Mr={},Cr=function _parseTransform(t,e){var r=t._gsap||new qt(t);if("x"in r&&!e&&!r.uncache)return r;var i,n,a,s,o,u,h,l,f,c,d,p,_,m,g,v,y,T,b,w,x,k,O,M,C,P,S,A,D,z,R,E,F=t.style,L=r.scaleX<0,I="deg",B=getComputedStyle(t),N=Sd(t,gr)||"0";return i=n=a=u=h=l=f=c=d=0,s=o=1,r.svg=!(!t.getCTM||!Zd(t)),B.translate&&("none"===B.translate&&"none"===B.scale&&"none"===B.rotate||(F[mr]=("none"!==B.translate?"translate3d("+(B.translate+" 0 0").split(" ").slice(0,3).join(", ")+") ":"")+("none"!==B.rotate?"rotate("+B.rotate+") ":"")+("none"!==B.scale?"scale("+B.scale.split(" ").join(",")+") ":"")+("none"!==B[mr]?B[mr]:"")),F.scale=F.rotate=F.translate="none"),m=ne(t,r.svg),r.svg&&(M=r.uncache?(C=t.getBBox(),N=r.xOrigin-C.x+"px "+(r.yOrigin-C.y)+"px",""):!e&&t.getAttribute("data-svg-origin"),oe(t,M||N,!!M||r.originIsAbsolute,!1!==r.smooth,m)),p=r.xOrigin||0,_=r.yOrigin||0,m!==Or&&(T=m[0],b=m[1],w=m[2],x=m[3],i=k=m[4],n=O=m[5],6===m.length?(s=Math.sqrt(T*T+b*b),o=Math.sqrt(x*x+w*w),u=T||b?fr(b,T)*hr:0,(f=w||x?fr(w,x)*hr+u:0)&&(o*=Math.abs(Math.cos(f*lr))),r.svg&&(i-=p-(p*T+_*w),n-=_-(p*b+_*x))):(E=m[6],z=m[7],S=m[8],A=m[9],D=m[10],R=m[11],i=m[12],n=m[13],a=m[14],h=(g=fr(E,D))*hr,g&&(M=k*(v=Math.cos(-g))+S*(y=Math.sin(-g)),C=O*v+A*y,P=E*v+D*y,S=k*-y+S*v,A=O*-y+A*v,D=E*-y+D*v,R=z*-y+R*v,k=M,O=C,E=P),l=(g=fr(-w,D))*hr,g&&(v=Math.cos(-g),R=x*(y=Math.sin(-g))+R*v,T=M=T*v-S*y,b=C=b*v-A*y,w=P=w*v-D*y),u=(g=fr(b,T))*hr,g&&(M=T*(v=Math.cos(g))+b*(y=Math.sin(g)),C=k*v+O*y,b=b*v-T*y,O=O*v-k*y,T=M,k=C),h&&359.9<Math.abs(h)+Math.abs(u)&&(h=u=0,l=180-l),s=ka(Math.sqrt(T*T+b*b+w*w)),o=ka(Math.sqrt(O*O+E*E)),g=fr(k,O),f=2e-4<Math.abs(g)?g*hr:0,d=R?1/(R<0?-R:R):0),r.svg&&(M=t.getAttribute("transform"),r.forceCSS=t.setAttribute("transform","")||!le(Sd(t,mr)),M&&t.setAttribute("transform",M))),90<Math.abs(f)&&Math.abs(f)<270&&(L?(s*=-1,f+=u<=0?180:-180,u+=u<=0?180:-180):(o*=-1,f+=f<=0?180:-180)),e=e||r.uncache,r.x=i-((r.xPercent=i&&(!e&&r.xPercent||(Math.round(t.offsetWidth/2)===Math.round(-i)?-50:0)))?t.offsetWidth*r.xPercent/100:0)+"px",r.y=n-((r.yPercent=n&&(!e&&r.yPercent||(Math.round(t.offsetHeight/2)===Math.round(-n)?-50:0)))?t.offsetHeight*r.yPercent/100:0)+"px",r.z=a+"px",r.scaleX=ka(s),r.scaleY=ka(o),r.rotation=ka(u)+I,r.rotationX=ka(h)+I,r.rotationY=ka(l)+I,r.skewX=f+I,r.skewY=c+I,r.transformPerspective=d+"px",(r.zOrigin=parseFloat(N.split(" ")[2])||!e&&r.zOrigin||0)&&(F[gr]=Pr(N)),r.xOffset=r.yOffset=0,r.force3D=Y.force3D,r.renderTransform=r.svg?Er:Ve?Rr:Sr,r.uncache=0,r},Pr=function _firstTwoOnly(t){return(t=t.split(" "))[0]+" "+t[1]},Sr=function _renderNon3DTransforms(t,e){e.z="0px",e.rotationY=e.rotationX="0deg",e.force3D=0,Rr(t,e)},Ar="0deg",Dr="0px",zr=") ",Rr=function _renderCSSTransforms(t,e){var r=e||this,i=r.xPercent,n=r.yPercent,a=r.x,s=r.y,o=r.z,u=r.rotation,h=r.rotationY,l=r.rotationX,f=r.skewX,c=r.skewY,d=r.scaleX,p=r.scaleY,_=r.transformPerspective,m=r.force3D,g=r.target,v=r.zOrigin,y="",T="auto"===m&&t&&1!==t||!0===m;if(v&&(l!==Ar||h!==Ar)){var b,w=parseFloat(h)*lr,x=Math.sin(w),k=Math.cos(w);w=parseFloat(l)*lr,b=Math.cos(w),a=re(g,a,x*b*-v),s=re(g,s,-Math.sin(w)*-v),o=re(g,o,k*b*-v+v)}_!==Dr&&(y+="perspective("+_+zr),(i||n)&&(y+="translate("+i+"%, "+n+"%) "),!T&&a===Dr&&s===Dr&&o===Dr||(y+=o!==Dr||T?"translate3d("+a+", "+s+", "+o+") ":"translate("+a+", "+s+zr),u!==Ar&&(y+="rotate("+u+zr),h!==Ar&&(y+="rotateY("+h+zr),l!==Ar&&(y+="rotateX("+l+zr),f===Ar&&c===Ar||(y+="skew("+f+", "+c+zr),1===d&&1===p||(y+="scale("+d+", "+p+zr),g.style[mr]=y||"translate(0, 0)"},Er=function _renderSVGTransforms(t,e){var r,i,n,a,s,o=e||this,u=o.xPercent,h=o.yPercent,l=o.x,f=o.y,c=o.rotation,d=o.skewX,p=o.skewY,_=o.scaleX,m=o.scaleY,g=o.target,v=o.xOrigin,y=o.yOrigin,T=o.xOffset,b=o.yOffset,w=o.forceCSS,x=parseFloat(l),k=parseFloat(f);c=parseFloat(c),d=parseFloat(d),(p=parseFloat(p))&&(d+=p=parseFloat(p),c+=p),c||d?(c*=lr,d*=lr,r=Math.cos(c)*_,i=Math.sin(c)*_,n=Math.sin(c-d)*-m,a=Math.cos(c-d)*m,d&&(p*=lr,s=Math.tan(d-p),n*=s=Math.sqrt(1+s*s),a*=s,p&&(s=Math.tan(p),r*=s=Math.sqrt(1+s*s),i*=s)),r=ka(r),i=ka(i),n=ka(n),a=ka(a)):(r=_,a=m,i=n=0),(x&&!~(l+"").indexOf("px")||k&&!~(f+"").indexOf("px"))&&(x=ce(g,"x",l,"px"),k=ce(g,"y",f,"px")),(v||y||T||b)&&(x=ka(x+v-(v*r+y*n)+T),k=ka(k+y-(v*i+y*a)+b)),(u||h)&&(s=g.getBBox(),x=ka(x+u/100*s.width),k=ka(k+h/100*s.height)),s="matrix("+r+","+i+","+n+","+a+","+x+","+k+")",g.setAttribute("transform",s),w&&(g.style[mr]=s)};ja("padding,margin,Width,Radius",function(e,r){var t="Right",i="Bottom",n="Left",o=(r<3?["Top",t,i,n]:["Top"+n,"Top"+t,i+t,i+n]).map(function(t){return r<2?e+t:"border"+t+e});kr[1<r?"border"+e:e]=function(e,t,r,i,n){var a,s;if(arguments.length<4)return a=o.map(function(t){return wr(e,t,r)}),5===(s=a.join(" ")).split(a[0]).length?a[0]:s;a=(i+"").split(" "),s={},o.forEach(function(t,e){return s[t]=a[e]=a[e]||a[(e-1)/2|0]}),e.init(t,s,n)}});var Fr,Lr,Ir,Br={name:"css",register:Vd,targetTest:function targetTest(t){return t.style&&t.nodeType},init:function init(t,e,i,n,a){var s,o,u,h,l,f,c,d,p,_,m,g,v,y,T,b,w,x=this._props,k=t.style,O=i.vars.startAt;for(c in Ne||Vd(),this.styles=this.styles||Pd(t),b=this.styles.props,this.tween=i,e)if("autoRound"!==c&&(o=e[c],!mt[c]||!cc(c,e,i,n,t,a)))if(l=typeof o,f=kr[c],"function"===l&&(l=typeof(o=o.call(i,n,t,a))),"string"===l&&~o.indexOf("random(")&&(o=rb(o)),f)f(this,t,c,o,i)&&(T=1);else if("--"===c.substr(0,2))s=(getComputedStyle(t).getPropertyValue(c)+"").trim(),o+="",Et.lastIndex=0,Et.test(s)||(d=_a(s),(p=_a(o))?d!==p&&(s=ce(t,c,s,p)+p):d&&(o+=d)),this.add(k,"setProperty",s,o,n,a,0,0,c),x.push(c),b.push(c,0,k[c]);else if("undefined"!==l){if(O&&c in O?(s="function"==typeof O[c]?O[c].call(i,n,t,a):O[c],r(s)&&~s.indexOf("random(")&&(s=rb(s)),_a(s+"")||"auto"===s||(s+=Y.units[c]||_a(wr(t,c))||""),"="===(s+"").charAt(1)&&(s=wr(t,c))):s=wr(t,c),h=parseFloat(s),(_="string"===l&&"="===o.charAt(1)&&o.substr(0,2))&&(o=o.substr(2)),u=parseFloat(o),c in _r&&("autoAlpha"===c&&(1===h&&"hidden"===wr(t,"visibility")&&u&&(h=0),b.push("visibility",0,k.visibility),_d(this,k,"visibility",h?"inherit":"hidden",u?"inherit":"hidden",!u)),"scale"!==c&&"transform"!==c&&~(c=_r[c]).indexOf(",")&&(c=c.split(",")[0])),m=c in ur){if(this.styles.save(c),w=o,"string"===l&&"var(--"===o.substring(0,6)){if("calc("===(o=Sd(t,o.substring(4,o.indexOf(")")))).substring(0,5)){var M=t.style.perspective;t.style.perspective=o,o=Sd(t,"perspective"),M?t.style.perspective=M:$d(t,"perspective")}u=parseFloat(o)}if(g||((v=t._gsap).renderTransform&&!e.parseTransform||Cr(t,e.parseTransform),y=!1!==e.smoothOrigin&&v.smooth,(g=this._pt=new we(this._pt,k,mr,0,1,v.renderTransform,v,0,-1)).dep=1),"scale"===c)this._pt=new we(this._pt,v,"scaleY",v.scaleY,(_?ma(v.scaleY,_+u):u)-v.scaleY||0,xd),this._pt.u=0,x.push("scaleY",c),c+="X";else{if("transformOrigin"===c){b.push(gr,0,k[gr]),o=ge(o),v.svg?oe(t,o,0,y,0,this):((p=parseFloat(o.split(" ")[2])||0)!==v.zOrigin&&_d(this,v,"zOrigin",v.zOrigin,p),_d(this,k,c,Pr(s),Pr(o)));continue}if("svgOrigin"===c){oe(t,o,1,y,0,this);continue}if(c in Mr){ye(this,v,c,h,_?ma(h,_+o):o);continue}if("smoothOrigin"===c){_d(this,v,"smooth",v.smooth,o);continue}if("force3D"===c){v[c]=o;continue}if("transform"===c){Ae(this,o,t);continue}}}else c in k||(c=yr(c)||c);if(m||(u||0===u)&&(h||0===h)&&!pr.test(o)&&c in k)u=u||0,(d=(s+"").substr((h+"").length))!==(p=_a(o)||(c in Y.units?Y.units[c]:d))&&(h=ce(t,c,s,p)),this._pt=new we(this._pt,m?v:k,c,h,(_?ma(h,_+u):u)-h,m||"px"!==p&&"zIndex"!==c||!1===e.autoRound?xd:Bd),this._pt.u=p||0,m&&w!==o?(this._pt.b=s,this._pt.e=w,this._pt.r=Ad):d!==p&&"%"!==p&&(this._pt.b=s,this._pt.r=zd);else if(c in k)ee.call(this,t,c,s,_?_+o:o);else if(c in t)this.add(t,c,s||t[c],_?_+o:o,n,a);else if("parseTransform"!==c){S(c,o);continue}m||(c in k?b.push(c,0,k[c]):"function"==typeof t[c]?b.push(c,2,t[c]()):b.push(c,1,s||t[c])),x.push(c)}T&&be(this)},render:function render(t,e){if(e.tween._time||!je())for(var r=e._pt;r;)r.r(t,r.d),r=r._next;else e.styles.revert()},get:wr,aliases:_r,getSetter:function getSetter(t,e,r){var i=_r[e];return i&&i.indexOf(",")<0&&(e=i),e in ur&&e!==gr&&(t._gsap.x||wr(t,"x"))?r&&Ye===r?"scale"===e?Hd:Gd:(Ye=r||{})&&("scale"===e?Id:Jd):t.style&&!u(t.style[e])?Ed:~e.indexOf("-")?Fd:ue(t,e)},core:{_removeProperty:$d,_getMatrix:ne}};Fe.utils.checkPrefix=yr,Fe.core.getStyleSaver=Pd,Ir=ja((Fr="x,y,z,scale,scaleX,scaleY,xPercent,yPercent")+","+(Lr="rotation,rotationX,rotationY,skewX,skewY")+",transform,transformOrigin,svgOrigin,force3D,smoothOrigin,transformPerspective",function(t){ur[t]=1}),ja(Lr,function(t){Y.units[t]="deg",Mr[t]=1}),_r[Ir[13]]=Fr+","+Lr,ja("0:translateX,1:translateY,2:translateZ,8:rotate,8:rotationZ,8:rotateZ,9:rotateX,10:rotateY",function(t){var e=t.split(":");_r[e[1]]=Ir[e[0]]}),ja("x,y,z,top,right,bottom,left,width,height,fontSize,padding,margin,perspective",function(t){Y.units[t]="px"}),Fe.registerPlugin(Br);var Nr=Fe.registerPlugin(Br)||Fe,Ur=Nr.core.Tween;e.Back=rr,e.Bounce=nr,e.CSSPlugin=Br,e.Circ=or,e.Cubic=Qe,e.Elastic=er,e.Expo=sr,e.Linear=He,e.Power0=qe,e.Power1=Xe,e.Power2=Ge,e.Power3=Ze,e.Power4=We,e.Quad=$e,e.Quart=Je,e.Quint=Ke,e.Sine=ar,e.SteppedEase=ir,e.Strong=tr,e.TimelineLite=Gt,e.TimelineMax=Gt,e.TweenLite=te,e.TweenMax=Ur,e.default=Nr,e.gsap=Nr;if (typeof(window)==="undefined"||window!==e){Object.defineProperty(e,"__esModule",{value:!0})} else {delete e.default}});

/* --- CustomEase.min.js --- */
/*!
 * CustomEase 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(e,t){"object"==typeof exports&&"undefined"!=typeof module?t(exports):"function"==typeof define&&define.amd?define(["exports"],t):t((e=e||self).window=e.window||{})}(this,function(e){"use strict";function m(e){return Math.round(1e5*e)/1e5||0}function n(e){return e.closed=Math.abs(e[0]-e[e.length-2])<.001&&Math.abs(e[1]-e[e.length-1])<.001}var w=/[achlmqstvz]|(-?\d*\.?\d*(?:e[\-+]?\d+)?)[0-9]/gi,P=/[\+\-]?\d*\.?\d+e[\+\-]?\d+/gi,Y=Math.PI/180,k=Math.sin,B=Math.cos,F=Math.abs,J=Math.sqrt;function arcToSegment(e,t,n,s,a,r,i,o,h){if(e!==o||t!==h){n=F(n),s=F(s);var u=a%360*Y,f=B(u),c=k(u),l=Math.PI,g=2*l,m=(e-o)/2,x=(t-h)/2,d=f*m+c*x,y=-c*m+f*x,p=d*d,M=y*y,v=p/(n*n)+M/(s*s);1<v&&(n=J(v)*n,s=J(v)*s);var C=n*n,E=s*s,b=(C*E-C*M-E*p)/(C*M+E*p);b<0&&(b=0);var w=(r===i?-1:1)*J(b),P=n*y/s*w,S=-s*d/n*w,N=f*P-c*S+(e+o)/2,D=c*P+f*S+(t+h)/2,T=(d-P)/n,V=(y-S)/s,_=(-d-P)/n,q=(-y-S)/s,A=T*T+V*V,R=(V<0?-1:1)*Math.acos(T/J(A)),G=(T*q-V*_<0?-1:1)*Math.acos((T*_+V*q)/J(A*(_*_+q*q)));isNaN(G)&&(G=l),!i&&0<G?G-=g:i&&G<0&&(G+=g),R%=g,G%=g;var L,O=Math.ceil(F(G)/(g/4)),j=[],z=G/O,I=4/3*k(z/2)/(1+B(z/2)),H=f*n,Q=c*n,Z=c*-s,U=f*s;for(L=0;L<O;L++)d=B(a=R+L*z),y=k(a),T=B(a+=z),V=k(a),j.push(d-I*y,y+I*d,T+I*V,V-I*T,T,V);for(L=0;L<j.length;L+=2)d=j[L],y=j[L+1],j[L]=d*H+y*Z+N,j[L+1]=d*Q+y*U+D;return j[L-2]=o,j[L-1]=h,j}}function stringToRawPath(e){function fb(e,t,n,s){c=(n-e)/3,l=(s-t)/3,h.push(e+c,t+l,n-c,s-l,n,s)}var t,s,a,r,i,o,h,u,f,c,l,g,m,x,d,y=(e+"").replace(P,function(e){var t=+e;return t<1e-4&&-1e-4<t?0:t}).match(w)||[],p=[],M=0,v=0,C=y.length,E=0,b="ERROR: malformed path: "+e;if(!e||!isNaN(y[0])||isNaN(y[1]))return console.log(b),p;for(t=0;t<C;t++)if(m=i,isNaN(y[t])?o=(i=y[t].toUpperCase())!==y[t]:t--,a=+y[t+1],r=+y[t+2],o&&(a+=M,r+=v),t||(u=a,f=r),"M"===i)h&&(h.length<8?--p.length:E+=h.length,n(h)),M=u=a,v=f=r,h=[a,r],p.push(h),t+=2,i="L";else if("C"===i)o||(M=v=0),(h=h||[0,0]).push(a,r,M+1*y[t+3],v+1*y[t+4],M+=1*y[t+5],v+=1*y[t+6]),t+=6;else if("S"===i)c=M,l=v,"C"!==m&&"S"!==m||(c+=M-h[h.length-4],l+=v-h[h.length-3]),o||(M=v=0),h.push(c,l,a,r,M+=1*y[t+3],v+=1*y[t+4]),t+=4;else if("Q"===i)c=M+2/3*(a-M),l=v+2/3*(r-v),o||(M=v=0),M+=1*y[t+3],v+=1*y[t+4],h.push(c,l,M+2/3*(a-M),v+2/3*(r-v),M,v),t+=4;else if("T"===i)c=M-h[h.length-4],l=v-h[h.length-3],h.push(M+c,v+l,a+2/3*(M+1.5*c-a),r+2/3*(v+1.5*l-r),M=a,v=r),t+=2;else if("H"===i)fb(M,v,M=a,v),t+=1;else if("V"===i)fb(M,v,M,v=a+(o?v-M:0)),t+=1;else if("L"===i||"Z"===i)"Z"===i&&(a=u,r=f,h.closed=!0),("L"===i||.5<F(M-a)||.5<F(v-r))&&(fb(M,v,a,r),"L"===i&&(t+=2)),M=a,v=r;else if("A"===i){if(x=y[t+4],d=y[t+5],c=y[t+6],l=y[t+7],s=7,1<x.length&&(x.length<3?(l=c,c=d,s--):(l=d,c=x.substr(2),s-=2),d=x.charAt(1),x=x.charAt(0)),g=arcToSegment(M,v,+y[t+1],+y[t+2],+y[t+3],+x,+d,(o?M:0)+1*c,(o?v:0)+1*l),t+=s,g)for(s=0;s<g.length;s++)h.push(g[s]);M=h[h.length-2],v=h[h.length-1]}else console.log(b);return(t=h.length)<6?(p.pop(),t=0):n(h),p.totalPoints=E+t,p}function q(){return M||"undefined"!=typeof window&&(M=window.gsap)&&M.registerPlugin&&M}function r(){(M=q())?(M.registerEase("_CE",i.create),s=1):console.warn("Please gsap.registerPlugin(CustomEase)")}function t(e){return~~(1e3*e+(e<0?-.5:.5))/1e3}function y(e,t,n,s,a,r,i,o,h,u,f){var c,l=(e+n)/2,g=(t+s)/2,m=(n+a)/2,x=(s+r)/2,d=(a+i)/2,p=(r+o)/2,M=(l+m)/2,v=(g+x)/2,C=(m+d)/2,E=(x+p)/2,b=(M+C)/2,w=(v+E)/2,P=i-e,S=o-t,N=Math.abs((n-i)*S-(s-o)*P),D=Math.abs((a-i)*S-(r-o)*P);return u||(u=[{x:e,y:t},{x:i,y:o}],f=1),u.splice(f||u.length-1,0,{x:b,y:w}),h*(P*P+S*S)<(N+D)*(N+D)&&(c=u.length,y(e,t,l,g,M,v,b,w,h,u,f),y(b,w,C,E,d,p,i,o,h,u,f+1+(u.length-c))),u}var M,s,a,p=/[-+=.]*\d+[.e\-+]*\d*[e\-+]*\d*/gi,v=/[cLlsSaAhHvVtTqQ]/g,i=((a=CustomEase.prototype).setData=function setData(e,t){t=t||{};var n,s,a,r,i,o,h,u,f,c=(e=e||"0,0,1,1").match(p),l=1,g=[],m=[],x=t.precision||1,d=x<=1;if(this.data=e,(v.test(e)||~e.indexOf("M")&&e.indexOf("C")<0)&&(c=stringToRawPath(e)[0]),4===(n=c.length))c.unshift(0,0),c.push(1,1),n=8;else if((n-2)%6)throw"Invalid CustomEase";for(0==+c[0]&&1==+c[n-2]||function _normalize(e,t,n){n||0===n||(n=Math.max(+e[e.length-1],+e[1]));var s,a=-1*e[0],r=-n,i=e.length,o=1/(+e[i-2]+a),h=-t||(Math.abs(e[i-1]-e[1])<.01*(e[i-2]-e[0])?function _findMinimum(e){var t,n=e.length,s=1e20;for(t=1;t<n;t+=6)+e[t]<s&&(s=+e[t]);return s}(e)+r:+e[i-1]+r);for(h=h?1/h:-o,s=0;s<i;s+=2)e[s]=(+e[s]+a)*o,e[s+1]=(+e[s+1]+r)*h}(c,t.height,t.originY),this.segment=c,r=2;r<n;r+=6)s={x:+c[r-2],y:+c[r-1]},a={x:+c[r+4],y:+c[r+5]},g.push(s,a),y(s.x,s.y,+c[r],+c[r+1],+c[r+2],+c[r+3],a.x,a.y,1/(2e5*x),g,g.length-1);for(n=g.length,r=0;r<n;r++)h=g[r],u=g[r-1]||h,(h.x>u.x||u.y!==h.y&&u.x===h.x||h===u)&&h.x<=1?(u.cx=h.x-u.x,u.cy=h.y-u.y,u.n=h,u.nx=h.x,d&&1<r&&2<Math.abs(u.cy/u.cx-g[r-2].cy/g[r-2].cx)&&(d=0),u.cx<l&&(u.cx?l=u.cx:(u.cx=.001,r===n-1&&(u.x-=.001,l=Math.min(l,.001),d=0)))):(g.splice(r--,1),n--);if(i=1/(n=1/l+1|0),h=g[o=0],d){for(r=0;r<n;r++)f=r*i,h.nx<f&&(h=g[++o]),s=h.y+(f-h.x)/h.cx*h.cy,m[r]={x:f,cx:i,y:s,cy:0,nx:9},r&&(m[r-1].cy=s-m[r-1].y);o=g[g.length-1],m[n-1].cy=o.y-s,m[n-1].cx=o.x-m[m.length-1].x}else{for(r=0;r<n;r++)h.nx<r*i&&(h=g[++o]),m[r]=h;o<g.length-1&&(m[r-1]=g[g.length-2])}return this.ease=function(e){var t=m[e*n|0]||m[n-1];return t.nx<e&&(t=t.n),t.y+(e-t.x)/t.cx*t.cy},(this.ease.custom=this).id&&M&&M.registerEase(this.id,this.ease),this},a.getSVGData=function getSVGData(e){return CustomEase.getSVGData(this,e)},CustomEase.create=function create(e,t,n){return new CustomEase(e,t,n).ease},CustomEase.register=function register(e){M=e,r()},CustomEase.get=function get(e){return M.parseEase(e)},CustomEase.getSVGData=function getSVGData(e,n){var s,a,r,i,o,h,u,f,c,l,g=(n=n||{}).width||100,x=n.height||100,d=n.x||0,y=(n.y||0)+x,p=M.utils.toArray(n.path)[0];if(n.invert&&(x=-x,y=0),"string"==typeof e&&(e=M.parseEase(e)),e.custom&&(e=e.custom),e instanceof CustomEase)s=function rawPathToString(e){!function _isNumber(e){return"number"==typeof e}(e[0])||(e=[e]);var t,n,s,a,r="",i=e.length;for(n=0;n<i;n++){for(a=e[n],r+="M"+m(a[0])+","+m(a[1])+" C",t=a.length,s=2;s<t;s++)r+=m(a[s++])+","+m(a[s++])+" "+m(a[s++])+","+m(a[s++])+" "+m(a[s++])+","+m(a[s])+" ";a.closed&&(r+="z")}return r}(function transformRawPath(e,t,n,s,a,r,i){for(var o,h,u,f,c,l=e.length;-1<--l;)for(h=(o=e[l]).length,u=0;u<h;u+=2)f=o[u],c=o[u+1],o[u]=f*t+c*s+r,o[u+1]=f*n+c*a+i;return e._dirty=1,e}([e.segment.slice(0)],g,0,0,-x,d,y));else{for(s=[d,y],i=1/(u=Math.max(5,200*(n.precision||1))),f=5/(u+=2),c=t(d+i*g),a=((l=t(y+e(i)*-x))-y)/(c-d),r=2;r<u;r++)o=t(d+r*i*g),h=t(y+e(r*i)*-x),(Math.abs((h-l)/(o-c)-a)>f||r===u-1)&&(s.push(c,l),a=(h-l)/(o-c)),c=o,l=h;s="M"+s.join(",")}return p&&p.setAttribute("d",s),s},CustomEase);function CustomEase(e,t,n){s||r(),this.id=e,this.setData(t,n)}i.version="3.15.1",i.headless=!0,q()&&M.registerPlugin(i),e.CustomEase=i,e.default=i;if (typeof(window)==="undefined"||window!==e){Object.defineProperty(e,"__esModule",{value:!0})} else {delete e.default}});

/* --- CustomWiggle.min.js --- */
/*!
 * CustomWiggle 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(e,t){"object"==typeof exports&&"undefined"!=typeof module?t(exports):"function"==typeof define&&define.amd?define(["exports"],t):t((e=e||self).window=e.window||{})}(this,function(e){"use strict";function g(){return n||"undefined"!=typeof window&&(n=window.gsap)&&n.registerPlugin&&n}function i(e){return e}function j(e){if(!C)if(n=g(),M=n&&n.parseEase("_CE")){for(var t in y)y[t]=M("",y[t]);C=1,o("wiggle").config=function(e){return"object"==typeof e?o("",e):o("wiggle("+e+")",{wiggles:+e})}}else e&&console.warn("Please gsap.registerPlugin(CustomEase, CustomWiggle)")}function k(t,e){return"function"!=typeof t&&(t=n.parseEase(t)||M("",t)),t.custom||!e?t:function(e){return 1-t(e)}}var n,C,M,y={easeOut:"M0,1,C0.7,1,0.6,0,1,0",easeInOut:"M0,0,C0.1,0,0.24,1,0.444,1,0.644,1,0.6,0,1,0",anticipate:"M0,0,C0,0.222,0.024,0.386,0,0.4,0.18,0.455,0.65,0.646,0.7,0.67,0.9,0.76,1,0.846,1,1",uniform:"M0,0,C0,0.95,0,1,0,1,0,1,1,1,1,1,1,1,1,0,1,0"},o=function _create(e,t){C||j(1);var n,o,s,u,r,a,g,f,l,c=0|((t=t||{}).wiggles||10),p=1/c,d=p/2,m="anticipate"===t.type,h=y[t.type]||y.easeOut,w=i;if(m&&(w=h,h=y.easeOut),t.timingEase&&(w=k(t.timingEase)),t.amplitudeEase&&(h=k(t.amplitudeEase,!0)),f=[0,0,(a=w(d))/4,0,a/2,g=m?-h(d):h(d),a,g],"random"===t.type){for(f.length=4,n=w(p),o=2*Math.random()-1,l=2;l<c;l++)d=n,g=o,n=w(p*l),o=2*Math.random()-1,s=Math.atan2(o-f[f.length-3],n-f[f.length-4]),u=Math.cos(s)*p,r=Math.sin(s)*p,f.push(d-u,g-r,d,g,d+u,g+r);f.push(n,0,1,0)}else{for(l=1;l<c;l++)f.push(w(d+p/2),g),d+=p,g=(0<g?-1:1)*h(l*p),a=w(d),f.push(w(d-p/2),g,a,g);f.push(w(d+p/4),g,w(d+p/4),0,1,0)}for(l=f.length;-1<--l;)f[l]=~~(1e3*f[l])/1e3;return f[2]="C"+f[2],M(e,"M"+f.join(","))},t=(CustomWiggle.create=function create(e,t){return o(e,t)},CustomWiggle.register=function register(e){n=e,j()},CustomWiggle);function CustomWiggle(e,t){this.ease=o(e,t)}g()&&n.registerPlugin(t),t.version="3.15.1",e.CustomWiggle=t,e.default=t;if (typeof(window)==="undefined"||window!==e){Object.defineProperty(e,"__esModule",{value:!0})} else {delete e.default}});

/* --- CustomBounce.min.js --- */
/*!
 * CustomBounce 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(e,n){"object"==typeof exports&&"undefined"!=typeof module?n(exports):"function"==typeof define&&define.amd?define(["exports"],n):n((e=e||self).window=e.window||{})}(this,function(e){"use strict";function g(){return n||"undefined"!=typeof window&&(n=window.gsap)&&n.registerPlugin&&n}function h(e){n=g(),(j=n&&n.parseEase("_CE"))?(b=1,n.parseEase("bounce").config=function(e){return"object"==typeof e?t("",e):t("bounce("+e+")",{strength:+e})}):e&&console.warn("Please gsap.registerPlugin(CustomEase, CustomBounce)")}function i(e){var n,t=e.length,o=1/e[t-2];for(n=2;n<t;n+=2)e[n]=~~(e[n]*o*1e3)/1e3;e[t-2]=1}var n,b,j,t=function _create(e,n){b||h(1),n=n||{};var t,o,u,s,r,f,c,a=Math.min(.999,n.strength||.7),g=a,d=(n.squash||0)/100,p=d,l=1/.03,m=.2,C=1,w=.1,y=[0,0,.07,0,.1,1,.1,1],B=[0,0,0,0,.1,0,.1,0];for(r=0;r<200&&(f=w+(m*=g*((g+1)/2)),s=1-(C*=a*a),o=(u=w+.49*m)+.8*(u-(t=w+C/l)),d&&(w+=d,t+=d,u+=d,o+=d,f+=d,c=d/p,B.push(w-d,0,w-d,c,w-d/2,c,w,c,w,0,w,0,w,-.6*c,w+(f-w)/6,0,f,0),y.push(w-d,1,w,1,w,1),d*=a*a),y.push(w,1,t,s,u,s,o,s,f,1,f,1),a*=.95,l=C/(f-o),w=f,!(.999<s));r++);if(n.endAtStart&&"false"!==n.endAtStart){if(u=-.1,y.unshift(u,1,u,1,-.07,0),p)for(u-=d=2.5*p,y.unshift(u,1,u,1,u,1),B.splice(0,6),B.unshift(u,0,u,0,u,1,u+d/2,1,u+d,1,u+d,0,u+d,0,u+d,-.6,u+d+.033,0),r=0;r<B.length;r+=2)B[r]-=u;for(r=0;r<y.length;r+=2)y[r]-=u,y[r+1]=1-y[r+1]}return d&&(i(B),B[2]="C"+B[2],j(n.squashID||e+"-squash","M"+B.join(","))),i(y),y[2]="C"+y[2],j(e,"M"+y.join(","))},o=(CustomBounce.create=function create(e,n){return t(e,n)},CustomBounce.register=function register(e){n=e,h()},CustomBounce);function CustomBounce(e,n){this.ease=t(e,n)}g()&&n.registerPlugin(o),o.version="3.15.1",e.CustomBounce=o,e.default=o;if (typeof(window)==="undefined"||window!==e){Object.defineProperty(e,"__esModule",{value:!0})} else {delete e.default}});

/* --- DrawSVGPlugin.min.js --- */
/*!
 * DrawSVGPlugin 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(e,t){"object"==typeof exports&&"undefined"!=typeof module?t(exports):"function"==typeof define&&define.amd?define(["exports"],t):t((e=e||self).window=e.window||{})}(this,function(e){"use strict";function l(){return"undefined"!=typeof window}function m(){return t||l()&&(t=window.gsap)&&t.registerPlugin&&t}function p(e){return Math.round(1e4*e)/1e4}function q(e){return parseFloat(e)||0}function r(e,t){var r=q(e);return~e.indexOf("%")?r/100*t:r}function s(e,t){return q(e.getAttribute(t))}function u(e,t,r,n,s,i){return D(Math.pow((q(r)-q(e))*s,2)+Math.pow((q(n)-q(t))*i,2))}function v(e){return console.warn(e)}function w(e){return"non-scaling-stroke"===e.getAttribute("vector-effect")}function z(e){if(!(e=k(e)[0]))return 0;var t,r,n,i,o,a,f,h=e.tagName.toLowerCase(),l=e.style,d=1,c=1;w(e)&&(c=e.getScreenCTM(),d=D(c.a*c.a+c.b*c.b),c=D(c.d*c.d+c.c*c.c));try{r=e.getBBox()}catch(e){v("Some browsers won't measure invisible elements (like display:none or masks inside defs).")}var g=r||{x:0,y:0,width:0,height:0},_=g.x,y=g.y,x=g.width,m=g.height;if(r&&(x||m)||!M[h]||(x=s(e,M[h][0]),m=s(e,M[h][1]),"rect"!==h&&"line"!==h&&(x*=2,m*=2),"line"===h&&(_=s(e,"x1"),y=s(e,"y1"),x=Math.abs(x-_),m=Math.abs(m-y))),"path"===h)i=l.strokeDasharray,l.strokeDasharray="none",t=e.getTotalLength()||0,p(d)!==p(c)&&!b&&(b=1)&&v("Warning: <path> length cannot be measured when vector-effect is non-scaling-stroke and the element isn't proportionally scaled."),t*=(d+c)/2,l.strokeDasharray=i;else if("rect"===h)t=2*x*d+2*m*c;else if("line"===h)t=u(_,y,_+x,y+m,d,c);else if("polyline"===h||"polygon"===h)for(n=e.getAttribute("points").match(P)||[],"polygon"===h&&n.push(n[0],n[1]),t=0,o=2;o<n.length;o+=2)t+=u(n[o-2],n[o-1],n[o],n[o+1],d,c)||0;else"circle"!==h&&"ellipse"!==h||(a=x/2*d,f=m/2*c,t=Math.PI*(3*(a+f)-D((3*a+f)*(a+3*f))));return t||0}function A(e,t){if(!(e=k(e)[0]))return[0,0];t=t||z(e)+1;var r=f.getComputedStyle(e),n=r.strokeDasharray||"",s=q(r.strokeDashoffset),i=n.indexOf(",");return i<0&&(i=n.indexOf(" ")),t<(n=i<0?t:q(n.substr(0,i)))&&(n=t),[-s||0,n-s||0]}function B(){l()&&(f=window,d=t=m(),k=t.utils.toArray,c=t.core.getStyleSaver,g=t.core.reverting||function(){},h=-1!==((f.navigator||{}).userAgent||"").indexOf("Edge"))}var t,k,f,h,d,b,c,g,P=/[-+=\.]*\d+[\.e\-\+]*\d*[e\-\+]*\d*/gi,M={rect:["width","height"],circle:["r","r"],ellipse:["rx","ry"],line:["x2","y2"]},D=Math.sqrt,n={version:"3.15.1",name:"drawSVG",register:function register(e){t=e,B()},init:function init(e,t,n){if(!e.getBBox)return!1;d||B();var s,i,o,a=z(e);return this.styles=c&&c(e,"strokeDashoffset,strokeDasharray,strokeMiterlimit"),this.tween=n,this._style=e.style,this._target=e,t+""=="true"?t="0 100%":t?-1===(t+"").indexOf(" ")&&(t="0 "+t):t="0 0",i=function _parse(e,t,n){var s,i,o=e.indexOf(" ");return i=o<0?(s=void 0!==n?n+"":e,e):(s=e.substr(0,o),e.substr(o+1)),s=r(s,t),(i=r(i,t))<s?[i,s]:[s,i]}(t,a,(s=A(e,a))[0]),this._length=p(a),this._dash=p(s[1]-s[0]),this._offset=p(-s[0]),this._dashPT=this.add(this,"_dash",this._dash,p(i[1]-i[0]),0,0,0,0,0,1),this._offsetPT=this.add(this,"_offset",this._offset,p(-i[0]),0,0,0,0,0,1),h&&(o=f.getComputedStyle(e)).strokeLinecap!==o.strokeLinejoin&&(i=q(o.strokeMiterlimit),this.add(e.style,"strokeMiterlimit",i,i+.01)),this._live=w(e)||~(t+"").indexOf("live"),this._nowrap=~(t+"").indexOf("nowrap"),this._props.push("drawSVG"),1},render:function render(e,t){if(t.tween._time||!g()){var r,n,s,i,o=t._pt,a=t._style;if(o){for(t._live&&(r=z(t._target))!==t._length&&(n=r/t._length,t._length=r,t._offsetPT&&(t._offsetPT.s*=n,t._offsetPT.c*=n),t._dashPT?(t._dashPT.s*=n,t._dashPT.c*=n):t._dash*=n);o;)o.r(e,o.d),o=o._next;s=t._dash||e&&1!==e&&1e-4||0,r=t._length-s+.1,i=t._offset,s&&i&&s+Math.abs(i%t._length)>t._length-.05&&(i+=i<0?.005:-.005)&&(r+=.005),a.strokeDashoffset=s?i:i+.001,a.strokeDasharray=r<.1?"none":s?s+"px,"+(t._nowrap?999999:r)+"px":"0px, 999999px"}}else t.styles.revert()},getLength:z,getPosition:A};m()&&t.registerPlugin(n),e.DrawSVGPlugin=n,e.default=n;if (typeof(window)==="undefined"||window!==e){Object.defineProperty(e,"__esModule",{value:!0})} else {delete e.default}});

/* --- MorphSVGPlugin.min.js --- */
/*!
 * MorphSVGPlugin 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(t,e){"object"==typeof exports&&"undefined"!=typeof module?e(exports):"function"==typeof define&&define.amd?define(["exports"],e):e((t=t||self).window=t.window||{})}(this,function(t){"use strict";function _extends(){return(_extends=Object.assign||function(t){for(var e=1;e<arguments.length;e++){var n=arguments[e];for(var r in n)Object.prototype.hasOwnProperty.call(n,r)&&(t[r]=n[r])}return t}).apply(this,arguments)}function o(t){return"string"==typeof t}var y=/[achlmqstvz]|(-?\d*\.?\d*(?:e[\-+]?\d+)?)[0-9]/gi,N=/(?:(-)?\d*\.?\d*(?:e[\-+]?\d+)?)[0-9]/gi,b=/[\+\-]?\d*\.?\d+e[\+\-]?\d+/gi,r=/(^[#\.][a-z]|[a-y][a-z])/i,H=Math.PI/180,k=Math.sin,B=Math.cos,Q=Math.abs,J=Math.sqrt,z=Math.atan2,L=1e8,h=function _isNumber(t){return"number"==typeof t},A=function _round(t){return Math.round(1e5*t)/1e5||0},O=function _segmentIsClosed(t){return t.closed=Math.abs(t[0]-t[t.length-2])<.001&&Math.abs(t[1]-t[t.length-1])<.001},j=function _getSampleIndex(t,e,n){var r=t.length,a=~~(n*r);if(t[a]>e){for(;--a&&t[a]>e;);a<0&&(a=0)}else for(;t[++a]<e&&a<r;);return a<r?a:r-1};function reverseSegment(t){var e,n=0;for(t.reverse();n<t.length;n+=2)e=t[n],t[n]=t[n+1],t[n+1]=e;t.reversed=!t.reversed}var C={rect:"rx,ry,x,y,width,height",circle:"r,cx,cy",ellipse:"rx,ry,cx,cy",line:"x1,x2,y1,y2"};function convertToPath(t,e){var n,r,a,o,i,h,s,l,g,u,p,f,c,d,m,v,P,_,M,x,w,y,S=t.tagName.toLowerCase(),b=.552284749831;return"path"!==S&&t.getBBox?(h=function _createPath(t,e){var n,r=document.createElementNS("http://www.w3.org/2000/svg","path"),a=[].slice.call(t.attributes),o=a.length;for(e=","+e+",";-1<--o;)n=a[o].nodeName.toLowerCase(),e.indexOf(","+n+",")<0&&r.setAttributeNS(null,n,a[o].nodeValue);return r}(t,"x,y,width,height,cx,cy,rx,ry,r,x1,x2,y1,y2,points"),y=function _attrToObj(t,e){for(var n=e?e.split(","):[],r={},a=n.length;-1<--a;)r[n[a]]=+t.getAttribute(n[a])||0;return r}(t,C[S]),"rect"===S?(o=y.rx,i=y.ry||o,r=y.x,a=y.y,u=y.width-2*o,p=y.height-2*i,n=o||i?"M"+(v=(d=(c=r+o)+u)+o)+","+(_=a+i)+" V"+(M=_+p)+" C"+[v,x=M+i*b,m=d+o*b,w=M+i,d,w,d-(d-c)/3,w,c+(d-c)/3,w,c,w,f=r+o*(1-b),w,r,x,r,M,r,M-(M-_)/3,r,_+(M-_)/3,r,_,r,P=a+i*(1-b),f,a,c,a,c+(d-c)/3,a,d-(d-c)/3,a,d,a,m,a,v,P,v,_].join(",")+"z":"M"+(r+u)+","+a+" v"+p+" h"+-u+" v"+-p+" h"+u+"z"):"circle"===S||"ellipse"===S?(l="circle"===S?(o=i=y.r)*b:(o=y.rx,(i=y.ry)*b),n="M"+((r=y.cx)+o)+","+(a=y.cy)+" C"+[r+o,a+l,r+(s=o*b),a+i,r,a+i,r-s,a+i,r-o,a+l,r-o,a,r-o,a-l,r-s,a-i,r,a-i,r+s,a-i,r+o,a-l,r+o,a].join(",")+"z"):"line"===S?n="M"+y.x1+","+y.y1+" L"+y.x2+","+y.y2:"polyline"!==S&&"polygon"!==S||(n="M"+(r=(g=(t.getAttribute("points")+"").match(N)||[]).shift())+","+(a=g.shift())+" L"+g.join(","),"polygon"===S&&(n+=","+r+","+a+"z")),h.setAttribute("d",rawPathToString(h._gsRawPath=stringToRawPath(n))),e&&t.parentNode&&(t.parentNode.insertBefore(h,t),t.parentNode.removeChild(t)),h):t}function measureSegment(t,e,n){e=e||0,t.samples||(t.samples=[],t.lookup=[]);var r,a,o,i,h,s,l,g,u,p,f,c,d,m,v,P,_,M=~~t.resolution||12,x=1/M,w=n?e+6*n+1:t.length,y=t[e],S=t[e+1],b=e?e/6*M:0,T=t.samples,R=t.lookup,N=(e?t.minLength:L)||L,z=T[b+n*M-1],A=e?T[b-1]:0;for(T.length=R.length=0,a=e+2;a<w;a+=6){if(o=t[a+4]-y,i=t[a+2]-y,h=t[a]-y,g=t[a+5]-S,u=t[a+3]-S,p=t[a+1]-S,s=l=f=c=0,Q(o)<.01&&Q(g)<.01&&Q(h)+Q(p)<.01)8<t.length&&(t.splice(a,6),a-=6,w-=6);else for(r=1;r<=M;r++)s=l-(l=((m=x*r)*m*o+3*(d=1-m)*(m*i+d*h))*m),f=c-(c=(m*m*g+3*d*(m*u+d*p))*m),(P=J(f*f+s*s))<N&&(N=P),A+=P,T[b++]=A;y+=o,S+=g}if(z)for(z-=A;b<T.length;b++)T[b]+=z;if(T.length&&N){if(t.totalLength=_=T[T.length-1]||0,_/(t.minLength=N)<9999)for(P=v=0,r=0;r<_;r+=N)R[P++]=T[v]<r?++v:v}else t.totalLength=T[0]=0;return e?A-T[e/2-1]:A}function cacheRawPathMeasurements(t,e){var n,r,a;for(a=n=r=0;a<t.length;a++)t[a].resolution=~~e||12,n+=measureSegment(t[a]),r+=t[a].length;return t.totalPoints=r,t.totalLength=n,t}function arcToSegment(t,e,n,r,a,o,i,h,s){if(t!==h||e!==s){n=Q(n),r=Q(r);var l=a%360*H,g=B(l),u=k(l),p=Math.PI,f=2*p,c=(t-h)/2,d=(e-s)/2,m=g*c+u*d,v=-u*c+g*d,P=m*m,_=v*v,M=P/(n*n)+_/(r*r);1<M&&(n=J(M)*n,r=J(M)*r);var x=n*n,w=r*r,y=(x*w-x*_-w*P)/(x*_+w*P);y<0&&(y=0);var S=(o===i?-1:1)*J(y),b=n*v/r*S,T=-r*m/n*S,R=g*b-u*T+(t+h)/2,N=u*b+g*T+(e+s)/2,z=(m-b)/n,A=(v-T)/r,L=(-m-b)/n,O=(-v-T)/r,j=z*z+A*A,V=(A<0?-1:1)*Math.acos(z/J(j)),C=(z*O-A*L<0?-1:1)*Math.acos((z*L+A*O)/J(j*(L*L+O*O)));isNaN(C)&&(C=p),!i&&0<C?C-=f:i&&C<0&&(C+=f),V%=f,C%=f;var I,Y=Math.ceil(Q(C)/(f/4)),U=[],F=C/Y,X=4/3*k(F/2)/(1+B(F/2)),q=g*n,D=u*n,G=u*-r,E=g*r;for(I=0;I<Y;I++)m=B(a=V+I*F),v=k(a),z=B(a+=F),A=k(a),U.push(m-X*v,v+X*m,z+X*A,A-X*z,z,A);for(I=0;I<U.length;I+=2)m=U[I],v=U[I+1],U[I]=m*q+v*G+R,U[I+1]=m*D+v*E+N;return U[I-2]=h,U[I-1]=s,U}}function stringToRawPath(t){function xd(t,e,n,r){g=(n-t)/3,u=(r-e)/3,h.push(t+g,e+u,n-g,r-u,n,r)}var e,n,r,a,o,i,h,s,l,g,u,p,f,c,d,m=(t+"").replace(b,function(t){var e=+t;return e<1e-4&&-1e-4<e?0:e}).match(y)||[],v=[],P=0,_=0,M=m.length,x=0,w="ERROR: malformed path: "+t;if(!t||!isNaN(m[0])||isNaN(m[1]))return console.log(w),v;for(e=0;e<M;e++)if(f=o,isNaN(m[e])?i=(o=m[e].toUpperCase())!==m[e]:e--,r=+m[e+1],a=+m[e+2],i&&(r+=P,a+=_),e||(s=r,l=a),"M"===o)h&&(h.length<8?--v.length:x+=h.length,O(h)),P=s=r,_=l=a,h=[r,a],v.push(h),e+=2,o="L";else if("C"===o)i||(P=_=0),(h=h||[0,0]).push(r,a,P+1*m[e+3],_+1*m[e+4],P+=1*m[e+5],_+=1*m[e+6]),e+=6;else if("S"===o)g=P,u=_,"C"!==f&&"S"!==f||(g+=P-h[h.length-4],u+=_-h[h.length-3]),i||(P=_=0),h.push(g,u,r,a,P+=1*m[e+3],_+=1*m[e+4]),e+=4;else if("Q"===o)g=P+2/3*(r-P),u=_+2/3*(a-_),i||(P=_=0),P+=1*m[e+3],_+=1*m[e+4],h.push(g,u,P+2/3*(r-P),_+2/3*(a-_),P,_),e+=4;else if("T"===o)g=P-h[h.length-4],u=_-h[h.length-3],h.push(P+g,_+u,r+2/3*(P+1.5*g-r),a+2/3*(_+1.5*u-a),P=r,_=a),e+=2;else if("H"===o)xd(P,_,P=r,_),e+=1;else if("V"===o)xd(P,_,P,_=r+(i?_-P:0)),e+=1;else if("L"===o||"Z"===o)"Z"===o&&(r=s,a=l,h.closed=!0),("L"===o||.5<Q(P-r)||.5<Q(_-a))&&(xd(P,_,r,a),"L"===o&&(e+=2)),P=r,_=a;else if("A"===o){if(c=m[e+4],d=m[e+5],g=m[e+6],u=m[e+7],n=7,1<c.length&&(c.length<3?(u=g,g=d,n--):(u=d,g=c.substr(2),n-=2),d=c.charAt(1),c=c.charAt(0)),p=arcToSegment(P,_,+m[e+1],+m[e+2],+m[e+3],+c,+d,(i?P:0)+1*g,(i?_:0)+1*u),e+=n,p)for(n=0;n<p.length;n++)h.push(p[n]);P=h[h.length-2],_=h[h.length-1]}else console.log(w);return(e=h.length)<6?(v.pop(),e=0):O(h),v.totalPoints=x+e,v}function segmentToDistributedPoints(t,e){t.samples||measureSegment(t);for(var n,r,a,o,i,h,s,l,g,u,p,f,c,d,m=t.samples,v=t.lookup,P=t.resolution,_=t.totalLength,M=t.slice(0,2),x=[],w=t.length-4,y=6,S=0,b=0;y<w;y+=6).2<Math.abs(z(t[y+1]-t[y-1],t[y]-t[y-2])-z(t[y+3]-t[y+1],t[y+2]-t[y]))&&x.push(y);if(x.push(t.length-2),w=x.length,M.nonSmooth=f=[1],w<e)for(e-=w,i=0;i<w;i++){for(c=x[i],g=m[(d=Math.round(c/6*P))-1]-S,b+=r=Math.round(m[d-1]/_*e)-b,h=1/(1+r),s=1;s<=r;s++)u=S+g*s*h,a=(y=v.length?v[u<_?~~(u/t.minLength):v.length-1]||0:j(m,u,u/_))?m[y-1]:0,(o=m[y])<u&&(a=o,o=m[++y]),l=1-(n=1/P*((u-a)/(o-a)+y%P)||0),p=t[y=6*~~(y/P)],M.push(A((n*n*(t[y+6]-p)+3*l*(n*(t[y+4]-p)+l*(t[y+2]-p)))*n+p),A((n*n*(t[y+7]-(p=t[y+1]))+3*l*(n*(t[y+5]-p)+l*(t[y+3]-p)))*n+p));f[M.length]=1,M.push(t[c],t[c+1]),S+=g}return y=t.length-2,t.closed&&Math.abs(z(t[y+1]-t[y-1],t[y]-t[y-2])-z(t[3]-t[1],t[2]-t[0]))<=.2&&(f[0]=f[f.length-1]=0),M}function pointsToSegment(t,e){Q(t[0]-t[2])<1e-4&&Q(t[1]-t[3])<1e-4&&(t=t.slice(2));var n,r,a,o,i,h,s,l,g,u,p,f,c,d,m=t.length-2,v=+t[0],P=+t[1],_=+t[2],M=+t[3],x=[v,P,v,P],w=_-v,y=M-P,S=t.nonSmooth||[],b=Math.abs(t[m]-v)<.001&&Math.abs(t[m+1]-P)<.001;if(!m)return[v,P,v,P,v,P,v,P];for(b&&(t.push(_,M),_=v,M=P,v=t[m-2],P=t[m-1],t.unshift(v,P),m+=4,S=[0,0].concat(S)),e=e||0===e?+e:1,a=2;a<m;a+=2)n=v,r=P,v=_,P=M,_=+t[a+2],M=+t[a+3],v===_&&P===M||(o=w,i=y,w=_-v,y=M-P,S[a]?x.push(v-(v-n)/4,P-(P-r)/4,v,P,v+(_-v)/4,P+(M-P)/4):(l=((h=J(o*o+i*i))+(s=J(w*w+y*y)))*e*.25/J(Math.pow(w/s+o/h,2)+Math.pow(y/s+i/h,2)),p=v-((g=v-(v-n)*(h?l/h:0))+(((u=v+(_-v)*(s?l/s:0))-g)*(3*h/(h+s)+.5)/4||0)),d=P-((f=P-(P-r)*(h?l/h:0))+(((c=P+(M-P)*(s?l/s:0))-f)*(3*h/(h+s)+.5)/4||0)),x.push(A(g+p),A(f+d),A(v),A(P),A(u+p),A(c+d))));return v!==_||P!==M||x.length<4?x.push(A(_),A(M),A(_),A(M)):x.length-=2,2===x.length?x.push(v,P,v,P,v,P):b&&(x.splice(0,6),x.length-=6),x.closed=b,x}function rawPathToString(t){h(t[0])&&(t=[t]);var e,n,r,a,o="",i=t.length;for(n=0;n<i;n++){for(a=t[n],o+="M"+A(a[0])+","+A(a[1])+" C",e=a.length,r=2;r<e;r++)o+=A(a[r++])+","+A(a[r++])+" "+A(a[r++])+","+A(a[r++])+" "+A(a[r++])+","+A(a[r])+" ";a.closed&&(o+="z")}return o}function D(){return n||"undefined"!=typeof window&&(n=window.gsap)&&n.registerPlugin&&n}function E(t){return"function"==typeof t}function R(t){return console&&console.warn(t)}function S(t){return Math.round(1e5*t)/1e5||0}function T(t){var e,n=t.length,r=0,a=0;for(e=0;e<n;e++)r+=t[e++],a+=t[e];return[r/(n/2),a/(n/2)]}function U(t){var e,n,r,a=t.length,o=t[0],i=o,h=t[1],s=h;for(r=6;r<a;r+=6)o<(e=t[r])?o=e:e<i&&(i=e),h<(n=t[r+1])?h=n:n<s&&(s=n);return t.centerX=(o+i)/2,t.centerY=(h+s)/2,t.size=(o-i)*(h-s)}function V(t,e){void 0===e&&(e=3);for(var n,r,a,o,i,h,s,l,g,u,p,f,c,d,m,v,P=t.length,_=t[0][0],M=_,x=t[0][1],w=x,y=1/e;-1<--P;)for(n=(i=t[P]).length,o=6;o<n;o+=6)for(g=i[o],u=i[o+1],p=i[o+2]-g,d=i[o+3]-u,f=i[o+4]-g,m=i[o+5]-u,c=i[o+6]-g,v=i[o+7]-u,h=e;-1<--h;)_<(r=((s=y*h)*s*c+3*(l=1-s)*(s*f+l*p))*s+g)?_=r:r<M&&(M=r),x<(a=(s*s*v+3*l*(s*m+l*d))*s+u)?x=a:a<w&&(w=a);return t.centerX=(_+M)/2,t.centerY=(x+w)/2,t.left=M,t.width=_-M,t.top=w,t.height=x-w,t.size=(_-M)*(x-w)}function W(t,e){return e.length-t.length}function X(t,e){var n=t.size||U(t),r=e.size||U(e);return Math.abs(r-n)<(n+r)/20?e.centerX-t.centerX||e.centerY-t.centerY:r-n}function Y(t,e){var n,r,a=t.slice(0),o=t.length,i=o-2;for(e|=0,n=0;n<o;n++)r=(n+e)%i,t[n++]=a[r],t[n]=a[1+r]}function Z(t,e,n,r,a){var o,i,h,s,l=t.length,g=0,u=l-2;for(n*=6,i=0;i<l;i+=6)s=t[o=(i+n)%u]-(e[i]-r),h=t[1+o]-(e[i+1]-a),g+=M(h*h+s*s);return g}function $(t,e,n){var r,a,o,i=t.length,h=T(t),s=T(e),l=s[0]-h[0],g=s[1]-h[1],u=Z(t,e,0,l,g),p=0;for(o=6;o<i;o+=6)(a=Z(t,e,o/6,l,g))<u&&(u=a,p=o);if(n)for(reverseSegment(r=t.slice(0)),o=6;o<i;o+=6)(a=Z(r,e,o/6,l,g))<u&&(u=a,p=-o);return p/6}function _(t,e,n){for(var r,a,o,i,h,s,l=t.length,g=x,u=0,p=0;-1<--l;)for(s=(r=t[l]).length,h=0;h<s;h+=6)a=r[h]-e,o=r[h+1]-n,(i=M(a*a+o*o))<g&&(g=i,u=r[h],p=r[h+1]);return[u,p]}function aa(t,e,n,r,a,o){var i,h,s,l,g=e.length,u=0,p=Math.min(t.size||U(t),e[n].size||U(e[n]))*r,f=x,c=t.centerX+a,d=t.centerY+o;for(i=n;i<g&&!((e[i].size||U(e[i]))<p);i++)h=e[i].centerX-c,s=e[i].centerY-d,(l=M(h*h+s*s))<f&&(u=i,f=l);return l=e[u],e.splice(u,1),l}function ba(t,e,n){void 0===n&&(n=1);for(var r,a,o,i,h,s,l,g,u,p=t[e],f=t[e+1],c=t[e+2],d=t[e+3],m=t[e+4],v=t[e+5],P=t[e+6],_=t[e+7];0<n--;)s=(a=p+(c-p)*(r=1-1/(n+2)))+((o=c+(m-c)*r)-a)*r,l=(i=f+(d-f)*r)+((h=d+(v-d)*r)-i)*r,o+=((g=m+(P-m)*r)-o)*r,h+=((u=v+(_-v)*r)-h)*r,t.splice(e+2,4,c=S(a),d=S(i),m=S(s),v=S(l),P=S(s+(o-s)*r),_=S(l+(h-l)*r),S(o),S(h),S(g),S(u))}function ca(t){for(var e,n=t.length,r=-x;n--;)t[n]>r&&(r=t[n],e=n);return e}function da(t,e){for(var n=[],r=[],a=t.length-2,o=0;o<a;o+=6)n.push(Math.pow(t[o]-t[o+6],2)+Math.pow(t[o+1]-t[o+7],2));for(;e--;)r[o=ca(n)]=a=(r[o]||0)+1,n[o]*=a/(a+1);for(o=n.length;o--;)r[o]&&ba(t,6*o,r[o])}function ea(t,e){return e||cacheRawPathMeasurements(t),Math.max(4,Math.round(t.totalLength/4))}function fa(t){return t.slice(0).sort(W)}function ga(t){for(var e=t[0],n=t[1],r=2;r<t.length;r+=2)if(.01<Math.abs(t[r]-e)||.01<Math.abs(t[r+1]-n))return!1;return!0}function ha(t,e){var n,r,a,o,i,h=(e=e||{}).redraw,s=e.points,l=e.maxSegments,g=void 0===l?999:l,u=0,p=t,f=Array.isArray(s)?s:0;if(h=!1!==h)cacheRawPathMeasurements(t);else for(t.totalPoints=0,r=t.length;r--;)t.totalPoints+=t[r].length;for(f?(p=fa(t),i=(f=fa(f))[0].totalLength/Math.round(f[0].length/6)):(s&&"auto"!==s||(s=ea(t,h),h||(s-=Math.round(t.totalPoints/6))),s=Math.max(h?10:4,Math.min(999,s))),r=0;r<p.length;r++){if(a=p[r],n=Math.max(h?10:4,f?Math.round(f[r]?f[r].length/6:p[r].totalLength/i||0):Math.round((u/s+(h?a.totalLength/t.totalLength:a.length/t.totalPoints))*s)-u),!(g<=r||f&&(!f[r]||ga(f[r]))))if(h){o=pointsToSegment(segmentToDistributedPoints(a,n),e.curviness),a.length=0,a.push.apply(a,o)}else da(a,n);u+=n}return t}function ia(t,e,n,r,a){var o,i,h,s,l,g,u,p=e.length-t.length,f=0<p?e:t,c=0<p?t:e,d=0,m="complexity"===r?W:X,v="position"===r?0:"number"==typeof r?r:.8,P=c.length,M="object"==typeof n&&n.push?n.slice(0):[n],x="reverse"===M[0]||M[0]<0,w="log"===n;if(c[0]){if(1<f.length&&(t.sort(m),e.sort(m),f.size||V(f),c.size||V(c),g=f.centerX-c.centerX,u=f.centerY-c.centerY,m===X))for(P=0;P<c.length;P++)f.splice(P,0,aa(c[P],f,P,v,g,u));if(p)for(p<0&&(p=-p),f[0].length>c[0].length&&da(c[0],(f[0].length-c[0].length)/6|0),P=c.length;d<p;)f[P].size||U(f[P]),s=(h=_(c,f[P].centerX,f[P].centerY))[0],l=h[1],c[P++]=[s,l,s,l,s,l,s,l],c.totalPoints+=8,d++;for(P=0;P<t.length;P++)o=e[P],i=t[P],(p=o.length-i.length)<0?da(o,-p/6|0):0<p&&da(i,p/6|0),x&&!1!==a&&!i.reversed&&reverseSegment(i),(n=M[P]||0===M[P]?M[P]:"auto")&&(i.closed||Math.abs(i[0]-i[i.length-2])<.5&&Math.abs(i[1]-i[i.length-1])<.5?"auto"===n||"log"===n?(M[P]=n=$(i,o,!P||!1===a),n<0&&(x=!0,reverseSegment(i),n=-n),Y(i,6*n)):"reverse"!==n&&(P&&n<0&&reverseSegment(i),Y(i,6*(n<0?-n:n))):!x&&("auto"===n&&Math.abs(o[0]-i[0])+Math.abs(o[1]-i[1])+Math.abs(o[o.length-2]-i[i.length-2])+Math.abs(o[o.length-1]-i[i.length-1])>Math.abs(o[0]-i[i.length-2])+Math.abs(o[1]-i[i.length-1])+Math.abs(o[o.length-2]-i[0])+Math.abs(o[o.length-1]-i[1])||n%2)?(reverseSegment(i),M[P]=-1,x=!0):"auto"===n?M[P]=0:"reverse"===n&&(M[P]=-1),i.closed!==o.closed&&(i.closed=o.closed=!1));return w&&R("shapeIndex:["+M.join(",")+"]"),t.shapeIndex=M}}function ja(t,e,n,r,a){var o=stringToRawPath(t[0]),i=stringToRawPath(t[1]);ia(o,i,e||0===e?e:"auto",n,a)&&(t[0]=rawPathToString(o),t[1]=rawPathToString(i),"log"!==r&&!0!==r||R('precompile:["'+t[0]+'","'+t[1]+'"]'))}function la(t,e){var n,r,a,o,i,h,s,l=0,g=parseFloat(t[0]),u=parseFloat(t[1]),p=g+","+u+" ";for(n=.5*e/(.5*(a=t.length)-1),r=0;r<a-2;r+=2){if(l+=n,h=parseFloat(t[r+2]),s=parseFloat(t[r+3]),.999999<l)for(i=1/(Math.floor(l)+1),o=1;.999999<l;)p+=(g+(h-g)*i*o).toFixed(2)+","+(u+(s-u)*i*o).toFixed(2)+" ",l--,o++;p+=h+","+s+" ",g=h,u=s}return p}function ma(t){var e=t[0].match(G)||[],n=t[1].match(G)||[],r=n.length-e.length;0<r?t[0]=la(e,r):t[1]=la(n,-r)}function na(e){return isNaN(e)?ma:function(t){ma(t),t[1]=function _offsetPoints(t,e){if(!e)return t;var n,r,a,o=t.match(G)||[],i=o.length,h="";for(n="reverse"===e?(r=i-1,-2):(r=(2*(parseInt(e,10)||0)+1+100*i)%i,2),a=0;a<i;a+=2)h+=o[r-1]+","+o[r]+" ",r=(r+n)%i;return h}(t[1],parseInt(e,10))}}function pa(t){for(var e,n,r,a,o,i,h,s,l=t.length;-1<--l;)for((s=(e=t[l]).cpData=e.cpData||[]).length=0,h=e.length-2,i=0;i<h;i+=6)n=e[i]-e[i+2],r=e[i+1]-e[i+3],a=e[i+6]-e[i+4],o=e[i+7]-e[i+5],s[i+2]=p(r,n),s[i+3]=M(n*n+r*r),s[i+4]=p(o,a),s[i+5]=M(a*a+o*o);return t}function qa(t){var e=t.trim().split(" ");return{x:(~t.indexOf("left")?0:~t.indexOf("right")?100:isNaN(parseFloat(e[0]))?50:parseFloat(e[0]))/100,y:(~t.indexOf("top")?0:~t.indexOf("bottom")?100:isNaN(parseFloat(e[1]))?50:parseFloat(e[1]))/100}}function ra(t){return t!==t%e?t+(t<0?i:-i):t}function ta(t,e,n,r){var a,o,i=this._origin,h=this._eOrigin,s=t[n]-i.x,l=t[n+1]-i.y,g=M(s*s+l*l),u=p(l,s);return s=e[n]-h.x,l=e[n+1]-h.y,a=p(l,s)-u,o=ra(a),!r&&F&&Math.abs(o+F.ca)<f&&(r=F),this._anchorPT=F={_next:this._anchorPT,t:t,sa:u,ca:r&&o*r.ca<0&&Math.abs(o)>c?a:o,sl:g,cl:M(s*s+l*l)-g,i:n}}function ua(t){n=D(),a=a||n&&n.plugins.morphSVG,n&&a?(I=n.utils.toArray,m=n.core.reverting||function(){},a.prototype._tweenRotation=ta,q=1):t&&R("Please gsap.registerPlugin(MorphSVGPlugin)")}var n,I,F,q,a,m,p=Math.atan2,v=Math.cos,P=Math.sin,M=Math.sqrt,e=Math.PI,i=2*e,f=.3*e,c=.7*e,x=1e20,G=/[-+=.]*\d+[.e\-+]*\d*[e\-+]*\d*/gi,K=/(^[#.][a-z]|[a-y][a-z])/i,tt=/[achlmqstvz]/i,et="Use MorphSVGPlugin.convertToPath() to convert to a path before morphing.",nt={version:"3.15.1",name:"morphSVG",rawVars:1,register:function register(t,e){n=t,a=e,ua()},init:function init(t,e,n,r,a){if(q||ua(1),!e)return R("invalid shape"),!1;var o,i,h,s,l,g,u,p,f,c,d,m,v,P,_,M,x,w,y,S;if(E(e)&&(e=e.call(n,r,t,a)),"string"==typeof e||e.getBBox||e[0])e={shape:e};else if("object"==typeof e){for(i in o={},e)o[i]=E(e[i])&&"render"!==i?e[i].call(n,r,t,a):e[i];e=o}var b=t.nodeType?window.getComputedStyle(t):{},T=b.fill+"",N=!("none"===T||"0"===(T.match(G)||[])[3]||"evenodd"===b.fillRule),z=e.smooth,A=(e.origin||"50 50").split(",");if(!0===z||"auto"===z?z={}:"number"==typeof z&&(z={points:z}),l="POLYLINE"===(o=(t.nodeName+"").toUpperCase())||"POLYGON"===o,"PATH"!==o&&!l&&!e.prop)return R("Cannot morph a <"+o+"> element. "+et),!1;if(i="PATH"===o?"d":"points",!e.prop&&!E(t.setAttribute))return!1;if(s=function _parseShape(t,e,n){var r,a;return(!("string"==typeof t)||K.test(t)||(t.match(G)||[]).length<3)&&((r=I(t)[0])?(a=(r.nodeName+"").toUpperCase(),e&&"PATH"!==a&&(r=convertToPath(r,!1),a="PATH"),t=r.getAttribute("PATH"===a?"d":"points")||"",r===n&&(t=r.getAttributeNS(null,"data-original")||t)):(R("WARNING: invalid morph to: "+t),t=!1)),t}(e.shape||e.d||e.points||"","d"===i,t),l&&tt.test(s))return R("A <"+o+"> cannot accept path data. "+et),!1;if(g=e.shapeIndex||0===e.shapeIndex?e.shapeIndex:"auto",u=e.map||nt.defaultMap,this._prop=e.prop,this._render=e.render||nt.defaultRender,this._apply="updateTarget"in e?e.updateTarget:nt.defaultUpdateTarget,this._rnd=Math.pow(10,isNaN(e.precision)?2:+e.precision),this._tween=n,s){if(this._target=t,x="object"==typeof e.precompile,c=this._original=this._prop?t[this._prop]:t.getAttribute(i),this._prop||t.getAttributeNS(null,"data-original")||t.setAttributeNS(null,"data-original",c),"d"===i||this._prop){if(c=stringToRawPath(x?e.precompile[0]:c),d=stringToRawPath(x?e.precompile[1]:s),z){for(v=c.length;--v;)ga(c[v])&&c.splice(v,1);ha(c,_extends({},z,{points:+z.points||Math.max(ea(c),ea(d)),maxSegments:d.length})),ha(d,!1===z.redraw?z:_extends({},z,{points:c}))}if(!x&&!ia(c,d,g,u,N))return!1;for("log"!==e.precompile&&!0!==e.precompile||R('precompile:["'+rawPathToString(c)+'","'+rawPathToString(d)+'"]'),y="linear"!==(e.type||nt.defaultType),S=e.curveMode||y,pa(c),pa(d),y&&(c.size||V(c),d.size||V(d),w=qa(A[0]),this._origin=c.origin={x:c.left+w.x*c.width,y:c.top+w.y*c.height},A[1]&&(w=qa(A[1])),this._eOrigin={x:d.left+w.x*d.width,y:d.top+w.y*d.height}),this._rawPath=t._gsRawPath=c,v=c.length;-1<--v;){for(_=c[v],M=d[v],p=_.cpData,f=M.cpData,P=_.length,m=F=0;m<P;m+=6)M[m]===_[m]&&M[m+1]===_[m+1]||(h=y?this._tweenRotation(_,M,m):(h=this.add(_,m,_[m],M[m],0,0,0,0,0,1),this.add(_,m+1,_[m+1],M[m+1],0,0,0,0,0,1)||h));for(m=0;m<P;m+=2)S&&(p[m]!==f[m]||p[m+1]!==f[m+1])&&p[m+1]&&f[m+1]?this._controlPT={_next:this._controlPT,i:m,j:v,ai:3<m%6?m+2:m-2,sa:p[m],ca:ra(f[m]-p[m]),sl:p[m+1],cl:f[m+1]-p[m+1]}:(M[m]!==_[m]&&(h=this.add(_,m,_[m],M[m],0,0,0,0,0,1)),M[m+1]!==_[m+1]&&(h=this.add(_,m+1,_[m+1],M[m+1],0,0,0,0,0,1)||h))}}else h=this.add(t,"setAttribute",t.getAttribute(i)+"",s+"",r,a,0,na(g),i);y&&(this.add(this._origin,"x",this._origin.x,this._eOrigin.x,0,0,0,0,0,1),h=this.add(this._origin,"y",this._origin.y,this._eOrigin.y,0,0,0,0,0,1)),h&&(this._props.push("morphSVG"),h.end=z&&!1!==z.persist?rawPathToString(d):s,h.endProp=i)}return 1},render:function render(t,e){for(var n,r,a,o,i,h,s,l,g=e._rawPath,u=e._controlPT,p=e._anchorPT,f=e._rnd,c=e._target,d=e._pt;d;)d.r(t,d.d),d=d._next;if(1===t&&e._apply)for(d=e._pt;d;)d.end&&(e._prop?c[e._prop]=d.end:c.setAttribute(d.endProp,d.end)),d=d._next;else if(g){for(;p;)o=p.sa+t*p.ca,a=p.sl+t*p.cl,p.t[p.i]=e._origin.x+v(o)*a,p.t[p.i+1]=e._origin.y+P(o)*a,p=p._next;for(;u;)r=g[u.j],i=u.i,o=u.sa+t*u.ca,s=P(o),l=v(o),a=u.sl+t*u.cl,r[i]=r[u.ai]-l*a,r[i+1]=r[u.ai+1]-s*a,u=u._next;if(!t&&m()&&(g=stringToRawPath(e._original)),c._gsRawPath=g,e._apply){for(n="",h=0;h<g.length;h++){for(a=(r=g[h]).length,n+="M"+(r[0]*f|0)/f+" "+(r[1]*f|0)/f+" C",i=2;i<a;i++)n+=(r[i]*f|0)/f+" ";r.closed&&(n+="z")}e._prop?c[e._prop]=n:c.setAttribute("d",n)}}e._render&&g&&e._render.call(e._tween,g,c)},kill:function kill(){this._pt=this._rawPath=0},getRawPath:function getRawPath(t){var e,n=(t=o(t)&&r.test(t)&&document.querySelector(t)||t).getAttribute?t:0;return n&&(t=t.getAttribute("d"))?(n._gsPath||(n._gsPath={}),(e=n._gsPath[t])&&!e._dirty?e:n._gsPath[t]=stringToRawPath(t)):t?o(t)?stringToRawPath(t):h(t[0])?[t]:t:console.warn("Expecting a <path> element or an SVG path data string")},stringToRawPath:stringToRawPath,rawPathToString:rawPathToString,smoothRawPath:ha,normalizeStrings:function normalizeStrings(t,e,n){var r=n.shapeIndex,a=n.map,o=[t,e];return ja(o,r,a),o},pathFilter:ja,pointsFilter:ma,getTotalSize:V,equalizeSegmentQuantity:ia,convertToPath:function convertToPath$1(t,e){return I(t).map(function(t){return convertToPath(t,!1!==e)})},defaultType:"linear",defaultUpdateTarget:!0,defaultMap:"size"};D()&&n.registerPlugin(nt),t.MorphSVGPlugin=nt,t.default=nt;if (typeof(window)==="undefined"||window!==t){Object.defineProperty(t,"__esModule",{value:!0})} else {delete t.default}});

/* --- MotionPathPlugin.min.js --- */
/*!
 * MotionPathPlugin 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(t,e){"object"==typeof exports&&"undefined"!=typeof module?e(exports):"function"==typeof define&&define.amd?define(["exports"],e):e((t=t||self).window=t.window||{})}(this,function(t){"use strict";function p(t){return"string"==typeof t}function x(t){return Math.round(1e10*t)/1e10||0}function z(t,e,n,r){var a=t[e],o=1===r?6:subdivideSegment(a,n,r);if((o||!r)&&o+n+2<a.length)return t.splice(e,0,a.slice(0,n+o+2)),a.splice(0,n+o),1}function D(t,e){var n=t.length,r=t[n-1]||[],a=r.length;n&&e[0]===r[a-2]&&e[1]===r[a-1]&&(e=r.concat(e.slice(2)),n--),t[n]=e}var M=/[achlmqstvz]|(-?\d*\.?\d*(?:e[\-+]?\d+)?)[0-9]/gi,T=/(?:(-)?\d*\.?\d*(?:e[\-+]?\d+)?)[0-9]/gi,R=/[\+\-]?\d*\.?\d+e[\+\-]?\d+/gi,r=/(^[#\.][a-z]|[a-y][a-z])/i,V=Math.PI/180,s=180/Math.PI,F=Math.sin,Z=Math.cos,U=Math.abs,H=Math.sqrt,l=Math.atan2,A=1e8,h=function _isNumber(t){return"number"==typeof t},C={},_={},e=1e5,d=function _wrapProgress(t){return Math.round((t+A)%1*e)/e||(t<0?0:1)},N=function _round(t){return Math.round(t*e)/e||0},L=function _segmentIsClosed(t){return t.closed=Math.abs(t[0]-t[t.length-2])<.001&&Math.abs(t[1]-t[t.length-1])<.001},m=function _getSampleIndex(t,e,n){var r=t.length,a=~~(n*r);if(t[a]>e){for(;--a&&t[a]>e;);a<0&&(a=0)}else for(;t[++a]<e&&a<r;);return a<r?a:r-1},O=function _copyMetaData(t,e){return e.totalLength=t.totalLength,t.samples?(e.samples=t.samples.slice(0),e.lookup=t.lookup.slice(0),e.minLength=t.minLength,e.resolution=t.resolution):t.totalPoints&&(e.totalPoints=t.totalPoints),e};function getRawPath(t){var e,n=(t=p(t)&&r.test(t)&&document.querySelector(t)||t).getAttribute?t:0;return n&&(t=t.getAttribute("d"))?(n._gsPath||(n._gsPath={}),(e=n._gsPath[t])&&!e._dirty?e:n._gsPath[t]=stringToRawPath(t)):t?p(t)?stringToRawPath(t):h(t[0])?[t]:t:console.warn("Expecting a <path> element or an SVG path data string")}function reverseSegment(t){var e,n=0;for(t.reverse();n<t.length;n+=2)e=t[n],t[n]=t[n+1],t[n+1]=e;t.reversed=!t.reversed}var B={rect:"rx,ry,x,y,width,height",circle:"r,cx,cy",ellipse:"rx,ry,cx,cy",line:"x1,x2,y1,y2"};function convertToPath(t,e){var n,r,a,o,i,s,l,h,u,g,f,c,p,d,m,v,w,y,x,P,b,M,R=t.tagName.toLowerCase(),L=.552284749831;return"path"!==R&&t.getBBox?(s=function _createPath(t,e){var n,r=document.createElementNS("http://www.w3.org/2000/svg","path"),a=[].slice.call(t.attributes),o=a.length;for(e=","+e+",";-1<--o;)n=a[o].nodeName.toLowerCase(),e.indexOf(","+n+",")<0&&r.setAttributeNS(null,n,a[o].nodeValue);return r}(t,"x,y,width,height,cx,cy,rx,ry,r,x1,x2,y1,y2,points"),M=function _attrToObj(t,e){for(var n=e?e.split(","):[],r={},a=n.length;-1<--a;)r[n[a]]=+t.getAttribute(n[a])||0;return r}(t,B[R]),"rect"===R?(o=M.rx,i=M.ry||o,r=M.x,a=M.y,g=M.width-2*o,f=M.height-2*i,n=o||i?"M"+(v=(d=(p=r+o)+g)+o)+","+(y=a+i)+" V"+(x=y+f)+" C"+[v,P=x+i*L,m=d+o*L,b=x+i,d,b,d-(d-p)/3,b,p+(d-p)/3,b,p,b,c=r+o*(1-L),b,r,P,r,x,r,x-(x-y)/3,r,y+(x-y)/3,r,y,r,w=a+i*(1-L),c,a,p,a,p+(d-p)/3,a,d-(d-p)/3,a,d,a,m,a,v,w,v,y].join(",")+"z":"M"+(r+g)+","+a+" v"+f+" h"+-g+" v"+-f+" h"+g+"z"):"circle"===R||"ellipse"===R?(h="circle"===R?(o=i=M.r)*L:(o=M.rx,(i=M.ry)*L),n="M"+((r=M.cx)+o)+","+(a=M.cy)+" C"+[r+o,a+h,r+(l=o*L),a+i,r,a+i,r-l,a+i,r-o,a+h,r-o,a,r-o,a-h,r-l,a-i,r,a-i,r+l,a-i,r+o,a-h,r+o,a].join(",")+"z"):"line"===R?n="M"+M.x1+","+M.y1+" L"+M.x2+","+M.y2:"polyline"!==R&&"polygon"!==R||(n="M"+(r=(u=(t.getAttribute("points")+"").match(T)||[]).shift())+","+(a=u.shift())+" L"+u.join(","),"polygon"===R&&(n+=","+r+","+a+"z")),s.setAttribute("d",rawPathToString(s._gsRawPath=stringToRawPath(n))),e&&t.parentNode&&(t.parentNode.insertBefore(s,t),t.parentNode.removeChild(t)),s):t}function getRotationAtBezierT(t,e,n){var r,a=t[e],o=t[e+2],i=t[e+4];return a+=(o-a)*n,a+=((o+=(i-o)*n)-a)*n,r=o+(i+(t[e+6]-i)*n-o)*n-a,a=t[e+1],a+=((o=t[e+3])-a)*n,a+=((o+=((i=t[e+5])-o)*n)-a)*n,N(l(o+(i+(t[e+7]-i)*n-o)*n-a,r)*s)}function sliceRawPath(t,e,n){n=function _isUndefined(t){return void 0===t}(n)?1:x(n)||0,e=x(e)||0;var r=Math.max(0,~~(U(n-e)-1e-8)),a=function copyRawPath(t){for(var e=[],n=0;n<t.length;n++)e[n]=O(t[n],t[n].slice(0));return O(t,e)}(t);if(n<e&&(e=1-e,n=1-n,function _reverseRawPath(t,e){var n=t.length;for(e||t.reverse();n--;)t[n].reversed||reverseSegment(t[n])}(a),a.totalLength=0),e<0||n<0){var o=Math.abs(~~Math.min(e,n))+1;e+=o,n+=o}a.totalLength||cacheRawPathMeasurements(a);var i,s,l,h,u,g,f,c,p=1<n,d=getProgressData(a,e,C,!0),m=getProgressData(a,n,_),v=m.segment,w=d.segment,y=m.segIndex,P=d.segIndex,b=m.i,M=d.i,R=P===y,L=b===M&&R;if(p||r){for(i=y<P||R&&b<M||L&&m.t<d.t,z(a,P,M,d.t)&&(P++,i||(y++,L?(m.t=(m.t-d.t)/(1-d.t),b=0):R&&(b-=M))),Math.abs(1-(n-e))<1e-5?y=P-1:!m.t&&y?y--:z(a,y,b,m.t)&&i&&P++,1===d.t&&(P=(P+1)%a.length),u=[],f=1+(g=a.length)*r,f+=(g-(c=P)+y)%g,h=0;h<f;h++)D(u,a[c++%g]);a=u}else if(l=1===m.t?6:subdivideSegment(v,b,m.t),e!==n)for(s=subdivideSegment(w,M,L?d.t/m.t:d.t),R&&(l+=s),v.splice(b+l+2),(s||M)&&w.splice(0,M+s),h=a.length;h--;)(h<P||y<h)&&a.splice(h,1);else v.angle=getRotationAtBezierT(v,b+l,0),d=v[b+=l],m=v[b+1],v.length=v.totalLength=0,v.totalPoints=a.totalPoints=8,v.push(d,m,d,m,d,m,d,m);return a.totalLength=0,a}function measureSegment(t,e,n){e=e||0,t.samples||(t.samples=[],t.lookup=[]);var r,a,o,i,s,l,h,u,g,f,c,p,d,m,v,w,y,x=~~t.resolution||12,P=1/x,b=n?e+6*n+1:t.length,M=t[e],R=t[e+1],L=e?e/6*x:0,T=t.samples,S=t.lookup,C=(e?t.minLength:A)||A,_=T[L+n*x-1],N=e?T[L-1]:0;for(T.length=S.length=0,a=e+2;a<b;a+=6){if(o=t[a+4]-M,i=t[a+2]-M,s=t[a]-M,u=t[a+5]-R,g=t[a+3]-R,f=t[a+1]-R,l=h=c=p=0,U(o)<.01&&U(u)<.01&&U(s)+U(f)<.01)8<t.length&&(t.splice(a,6),a-=6,b-=6);else for(r=1;r<=x;r++)l=h-(h=((m=P*r)*m*o+3*(d=1-m)*(m*i+d*s))*m),c=p-(p=(m*m*u+3*d*(m*g+d*f))*m),(w=H(c*c+l*l))<C&&(C=w),N+=w,T[L++]=N;M+=o,R+=u}if(_)for(_-=N;L<T.length;L++)T[L]+=_;if(T.length&&C){if(t.totalLength=y=T[T.length-1]||0,y/(t.minLength=C)<9999)for(w=v=0,r=0;r<y;r+=C)S[w++]=T[v]<r?++v:v}else t.totalLength=T[0]=0;return e?N-T[e/2-1]:N}function cacheRawPathMeasurements(t,e){var n,r,a;for(a=n=r=0;a<t.length;a++)t[a].resolution=~~e||12,n+=measureSegment(t[a]),r+=t[a].length;return t.totalPoints=r,t.totalLength=n,t}function subdivideSegment(t,e,n){if(n<=0||1<=n)return 0;var r=t[e],a=t[e+1],o=t[e+2],i=t[e+3],s=t[e+4],l=t[e+5],h=r+(o-r)*n,u=o+(s-o)*n,g=a+(i-a)*n,f=i+(l-i)*n,c=h+(u-h)*n,p=g+(f-g)*n,d=s+(t[e+6]-s)*n,m=l+(t[e+7]-l)*n;return u+=(d-u)*n,f+=(m-f)*n,t.splice(e+2,4,N(h),N(g),N(c),N(p),N(c+(u-c)*n),N(p+(f-p)*n),N(u),N(f),N(d),N(m)),t.samples&&t.samples.splice(e/6*t.resolution|0,0,0,0,0,0,0,0),6}function getProgressData(t,e,n,r){n=n||{},t.totalLength||cacheRawPathMeasurements(t),(e<0||1<e)&&(e=d(e));var a,o,i,s,l,h,u,g=0,f=t[0];if(e)if(1===e)u=1,h=(f=t[g=t.length-1]).length-8;else{if(1<t.length){for(i=t.totalLength*e,l=h=0;(l+=t[h++].totalLength)<i;)g=h;e=(i-(s=l-(f=t[g]).totalLength))/(l-s)||0}a=f.samples,o=f.resolution,i=f.totalLength*e,s=(h=f.lookup.length?f.lookup[~~(i/f.minLength)]||0:m(a,i,e))?a[h-1]:0,(l=a[h])<i&&(s=l,l=a[++h]),u=1/o*((i-s)/(l-s)+h%o),h=6*~~(h/o),r&&1===u&&(h+6<f.length?(h+=6,u=0):g+1<t.length&&(h=u=0,f=t[++g]))}else u=h=g=0,f=t[0];return n.t=u,n.i=h,n.path=t,n.segment=f,n.segIndex=g,n}function getPositionOnPath(t,e,n,r){var a,o,i,s,l,h,u,g,f,c=t[0],p=r||{};if((e<0||1<e)&&(e=d(e)),c.lookup||cacheRawPathMeasurements(t),1<t.length){for(i=t.totalLength*e,l=h=0;(l+=t[h++].totalLength)<i;)c=t[h];e=(i-(s=l-c.totalLength))/(l-s)||0}return a=c.samples,o=c.resolution,i=c.totalLength*e,s=(h=c.lookup.length?c.lookup[e<1?~~(i/c.minLength):c.lookup.length-1]||0:m(a,i,e))?a[h-1]:0,(l=a[h])<i&&(s=l,l=a[++h]),f=1-(u=1/o*((i-s)/(l-s)+h%o)||0),g=c[h=6*~~(h/o)],p.x=N((u*u*(c[h+6]-g)+3*f*(u*(c[h+4]-g)+f*(c[h+2]-g)))*u+g),p.y=N((u*u*(c[h+7]-(g=c[h+1]))+3*f*(u*(c[h+5]-g)+f*(c[h+3]-g)))*u+g),n&&(p.angle=c.totalLength?getRotationAtBezierT(c,h,1<=u?1-1e-9:u||1e-9):c.angle||0),p}function transformRawPath(t,e,n,r,a,o,i){for(var s,l,h,u,g,f=t.length;-1<--f;)for(l=(s=t[f]).length,h=0;h<l;h+=2)u=s[h],g=s[h+1],s[h]=u*e+g*r+o,s[h+1]=u*n+g*a+i;return t._dirty=1,t}function arcToSegment(t,e,n,r,a,o,i,s,l){if(t!==s||e!==l){n=U(n),r=U(r);var h=a%360*V,u=Z(h),g=F(h),f=Math.PI,c=2*f,p=(t-s)/2,d=(e-l)/2,m=u*p+g*d,v=-g*p+u*d,w=m*m,y=v*v,x=w/(n*n)+y/(r*r);1<x&&(n=H(x)*n,r=H(x)*r);var P=n*n,b=r*r,M=(P*b-P*y-b*w)/(P*y+b*w);M<0&&(M=0);var R=(o===i?-1:1)*H(M),L=n*v/r*R,T=-r*m/n*R,S=u*L-g*T+(t+s)/2,C=g*L+u*T+(e+l)/2,_=(m-L)/n,N=(v-T)/r,A=(-m-L)/n,O=(-v-T)/r,B=_*_+N*N,E=(N<0?-1:1)*Math.acos(_/H(B)),z=(_*O-N*A<0?-1:1)*Math.acos((_*A+N*O)/H(B*(A*A+O*O)));isNaN(z)&&(z=f),!i&&0<z?z-=c:i&&z<0&&(z+=c),E%=c,z%=c;var D,I=Math.ceil(U(z)/(c/4)),Y=[],k=z/I,G=4/3*F(k/2)/(1+Z(k/2)),j=u*n,q=g*n,X=g*-r,$=u*r;for(D=0;D<I;D++)m=Z(a=E+D*k),v=F(a),_=Z(a+=k),N=F(a),Y.push(m-G*v,v+G*m,_+G*N,N-G*_,_,N);for(D=0;D<Y.length;D+=2)m=Y[D],v=Y[D+1],Y[D]=m*j+v*X+S,Y[D+1]=m*q+v*$+C;return Y[D-2]=s,Y[D-1]=l,Y}}function stringToRawPath(t){function Ef(t,e,n,r){u=(n-t)/3,g=(r-e)/3,s.push(t+u,e+g,n-u,r-g,n,r)}var e,n,r,a,o,i,s,l,h,u,g,f,c,p,d,m=(t+"").replace(R,function(t){var e=+t;return e<1e-4&&-1e-4<e?0:e}).match(M)||[],v=[],w=0,y=0,x=m.length,P=0,b="ERROR: malformed path: "+t;if(!t||!isNaN(m[0])||isNaN(m[1]))return console.log(b),v;for(e=0;e<x;e++)if(c=o,isNaN(m[e])?i=(o=m[e].toUpperCase())!==m[e]:e--,r=+m[e+1],a=+m[e+2],i&&(r+=w,a+=y),e||(l=r,h=a),"M"===o)s&&(s.length<8?--v.length:P+=s.length,L(s)),w=l=r,y=h=a,s=[r,a],v.push(s),e+=2,o="L";else if("C"===o)i||(w=y=0),(s=s||[0,0]).push(r,a,w+1*m[e+3],y+1*m[e+4],w+=1*m[e+5],y+=1*m[e+6]),e+=6;else if("S"===o)u=w,g=y,"C"!==c&&"S"!==c||(u+=w-s[s.length-4],g+=y-s[s.length-3]),i||(w=y=0),s.push(u,g,r,a,w+=1*m[e+3],y+=1*m[e+4]),e+=4;else if("Q"===o)u=w+2/3*(r-w),g=y+2/3*(a-y),i||(w=y=0),w+=1*m[e+3],y+=1*m[e+4],s.push(u,g,w+2/3*(r-w),y+2/3*(a-y),w,y),e+=4;else if("T"===o)u=w-s[s.length-4],g=y-s[s.length-3],s.push(w+u,y+g,r+2/3*(w+1.5*u-r),a+2/3*(y+1.5*g-a),w=r,y=a),e+=2;else if("H"===o)Ef(w,y,w=r,y),e+=1;else if("V"===o)Ef(w,y,w,y=r+(i?y-w:0)),e+=1;else if("L"===o||"Z"===o)"Z"===o&&(r=l,a=h,s.closed=!0),("L"===o||.5<U(w-r)||.5<U(y-a))&&(Ef(w,y,r,a),"L"===o&&(e+=2)),w=r,y=a;else if("A"===o){if(p=m[e+4],d=m[e+5],u=m[e+6],g=m[e+7],n=7,1<p.length&&(p.length<3?(g=u,u=d,n--):(g=d,u=p.substr(2),n-=2),d=p.charAt(1),p=p.charAt(0)),f=arcToSegment(w,y,+m[e+1],+m[e+2],+m[e+3],+p,+d,(i?w:0)+1*u,(i?y:0)+1*g),e+=n,f)for(n=0;n<f.length;n++)s.push(f[n]);w=s[s.length-2],y=s[s.length-1]}else console.log(b);return(e=s.length)<6?(v.pop(),e=0):L(s),v.totalPoints=P+e,v}function flatPointsToSegment(t,e){void 0===e&&(e=1);for(var n=t[0],r=0,a=[n,r],o=2;o<t.length;o+=2)a.push(n,r,t[o],r=(t[o]-n)*e/2,n=t[o],-r);return a}function pointsToSegment(t,e){U(t[0]-t[2])<1e-4&&U(t[1]-t[3])<1e-4&&(t=t.slice(2));var n,r,a,o,i,s,l,h,u,g,f,c,p,d,m=t.length-2,v=+t[0],w=+t[1],y=+t[2],x=+t[3],P=[v,w,v,w],b=y-v,M=x-w,R=t.nonSmooth||[],L=Math.abs(t[m]-v)<.001&&Math.abs(t[m+1]-w)<.001;if(!m)return[v,w,v,w,v,w,v,w];for(L&&(t.push(y,x),y=v,x=w,v=t[m-2],w=t[m-1],t.unshift(v,w),m+=4,R=[0,0].concat(R)),e=e||0===e?+e:1,a=2;a<m;a+=2)n=v,r=w,v=y,w=x,y=+t[a+2],x=+t[a+3],v===y&&w===x||(o=b,i=M,b=y-v,M=x-w,R[a]?P.push(v-(v-n)/4,w-(w-r)/4,v,w,v+(y-v)/4,w+(x-w)/4):(h=((s=H(o*o+i*i))+(l=H(b*b+M*M)))*e*.25/H(Math.pow(b/l+o/s,2)+Math.pow(M/l+i/s,2)),f=v-((u=v-(v-n)*(s?h/s:0))+(((g=v+(y-v)*(l?h/l:0))-u)*(3*s/(s+l)+.5)/4||0)),d=w-((c=w-(w-r)*(s?h/s:0))+(((p=w+(x-w)*(l?h/l:0))-c)*(3*s/(s+l)+.5)/4||0)),P.push(N(u+f),N(c+d),N(v),N(w),N(g+f),N(p+d))));return v!==y||w!==x||P.length<4?P.push(N(y),N(x),N(y),N(x)):P.length-=2,2===P.length?P.push(v,w,v,w,v,w):L&&(P.splice(0,6),P.length-=6),P.closed=L,P}function rawPathToString(t){h(t[0])&&(t=[t]);var e,n,r,a,o="",i=t.length;for(n=0;n<i;n++){for(a=t[n],o+="M"+N(a[0])+","+N(a[1])+" C",e=a.length,r=2;r<e;r++)o+=N(a[r++])+","+N(a[r++])+" "+N(a[r++])+","+N(a[r++])+" "+N(a[r++])+","+N(a[r])+" ";a.closed&&(o+="z")}return o}function S(t){var e=t.ownerDocument||t;!(G in t.style)&&"msTransform"in t.style&&(j=(G="msTransform")+"Origin");for(;e.parentNode&&(e=e.parentNode););if(v=window,E=new Q,e){w=(c=e).documentElement,y=e.body,(I=c.createElementNS("http://www.w3.org/2000/svg","g")).style.transform="none";var n=e.createElement("div"),r=e.createElement("div"),a=e&&(e.body||e.firstElementChild);a&&a.appendChild&&(a.appendChild(n),n.appendChild(r),n.style.position="static",n.style.transform="translate3d(0,0,1px)",k=r.offsetParent!==n,a.removeChild(n))}return e}function Y(t){return t.ownerSVGElement||("svg"===(t.tagName+"").toLowerCase()?t:null)}function $(t,e){if(t.parentNode&&(c||S(t))){var n=Y(t),r=n?n.getAttribute("xmlns")||"http://www.w3.org/2000/svg":"http://www.w3.org/1999/xhtml",a=n?e?"rect":"g":"div",o=2!==e?0:100,i=3===e?100:0,s={position:"absolute",display:"block",pointerEvents:"none",margin:"0",padding:"0"},l=c.createElementNS?c.createElementNS(r.replace(/^https/,"http"),a):c.createElement(a);return e&&(n?(b=b||$(t),l.setAttribute("width",.01),l.setAttribute("height",.01),l.setAttribute("transform","translate("+o+","+i+")"),l.setAttribute("fill","transparent"),b.appendChild(l)):(P||(P=$(t),Object.assign(P.style,s)),Object.assign(l.style,s,{width:"0.1px",height:"0.1px",top:i+"px",left:o+"px"}),P.appendChild(l))),l}throw"Need document and parent."}function ba(t,e){var n,r,a,o,i,s,l=Y(t),h=t===l,u=l?q:X,g=t.parentNode,f=g&&!l&&g.shadowRoot&&g.shadowRoot.appendChild?g.shadowRoot:g;if(t===v)return t;if(u.length||u.push($(t,1),$(t,2),$(t,3)),n=l?b:P,l)h?(o=-(a=function _getCTM(t){var e,n=t.getCTM();return n||(e=t.style[G],t.style[G]="none",t.appendChild(I),n=I.getCTM(),t.removeChild(I),e?t.style[G]=e:t.style.removeProperty(G.replace(/([A-Z])/g,"-$1").toLowerCase())),n||E.clone()}(t)).e/a.a,i=-a.f/a.d,r=E):t.getBBox?(a=t.getBBox(),o=(r=(r=t.transform?t.transform.baseVal:{}).numberOfItems?1<r.numberOfItems?function _consolidate(t){for(var e=new Q,n=0;n<t.numberOfItems;n++)e.multiply(t.getItem(n).matrix);return e}(r):r.getItem(0).matrix:E).a*a.x+r.c*a.y,i=r.b*a.x+r.d*a.y):(r=new Q,o=i=0),e&&"g"===t.tagName.toLowerCase()&&(o=i=0),(h||!t.getBoundingClientRect().width?l:g).appendChild(n),n.setAttribute("transform","matrix("+r.a+","+r.b+","+r.c+","+r.d+","+(r.e+o)+","+(r.f+i)+")");else{if(o=i=0,k)for(r=t.offsetParent,a=t;(a=a&&a.parentNode)&&a!==r&&a.parentNode;)4<(v.getComputedStyle(a)[G]+"").length&&(o=a.offsetLeft,i=a.offsetTop,a=0);if("absolute"!==(s=v.getComputedStyle(t)).position&&"fixed"!==s.position)for(r=t.offsetParent;g&&g!==r;)o+=g.scrollLeft||0,i+=g.scrollTop||0,g=g.parentNode;(a=n.style).top=t.offsetTop-i+"px",a.left=t.offsetLeft-o+"px",a[G]=s[G],a[j]=s[j],a.position="fixed"===s.position?"fixed":"absolute",f.appendChild(n)}return n}function ca(t,e,n,r,a,o,i){return t.a=e,t.b=n,t.c=r,t.d=a,t.e=o,t.f=i,t}var c,v,w,y,P,b,E,I,k,n,G="transform",j=G+"Origin",q=[],X=[],Q=((n=Matrix2D.prototype).inverse=function inverse(){var t=this.a,e=this.b,n=this.c,r=this.d,a=this.e,o=this.f,i=t*r-e*n||1e-10;return ca(this,r/i,-e/i,-n/i,t/i,(n*o-r*a)/i,-(t*o-e*a)/i)},n.multiply=function multiply(t){var e=this.a,n=this.b,r=this.c,a=this.d,o=this.e,i=this.f,s=t.a,l=t.c,h=t.b,u=t.d,g=t.e,f=t.f;return ca(this,s*e+h*r,s*n+h*a,l*e+u*r,l*n+u*a,o+g*e+f*r,i+g*n+f*a)},n.clone=function clone(){return new Matrix2D(this.a,this.b,this.c,this.d,this.e,this.f)},n.equals=function equals(t){var e=this.a,n=this.b,r=this.c,a=this.d,o=this.e,i=this.f;return e===t.a&&n===t.b&&r===t.c&&a===t.d&&o===t.e&&i===t.f},n.apply=function apply(t,e){void 0===e&&(e={});var n=t.x,r=t.y,a=this.a,o=this.b,i=this.c,s=this.d,l=this.e,h=this.f;return e.x=n*a+r*i+l||0,e.y=n*o+r*s+h||0,e},Matrix2D);function Matrix2D(t,e,n,r,a,o){void 0===t&&(t=1),void 0===e&&(e=0),void 0===n&&(n=0),void 0===r&&(r=1),void 0===a&&(a=0),void 0===o&&(o=0),ca(this,t,e,n,r,a,o)}function getGlobalMatrix(t,e,n,r){if(!t||!t.parentNode||(c||S(t)).documentElement===t)return new Q;var a=function _forceNonZeroScale(t){for(var e,n;t&&t!==y;)(n=t._gsap)&&n.uncache&&n.get(t,"x"),n&&!n.scaleX&&!n.scaleY&&n.renderTransform&&(n.scaleX=n.scaleY=1e-4,n.renderTransform(1,n),e?e.push(n):e=[n]),t=t.parentNode;return e}(t),o=Y(t)?q:X,i=ba(t,n),s=o[0].getBoundingClientRect(),l=o[1].getBoundingClientRect(),h=o[2].getBoundingClientRect(),u=i.parentNode,g=!r&&function _isFixed(t){return"fixed"===v.getComputedStyle(t).position||((t=t.parentNode)&&1===t.nodeType?_isFixed(t):void 0)}(t),f=new Q((l.left-s.left)/100,(l.top-s.top)/100,(h.left-s.left)/100,(h.top-s.top)/100,s.left+(g?0:function _getDocScrollLeft(){return v.pageXOffset||c.scrollLeft||w.scrollLeft||y.scrollLeft||0}()),s.top+(g?0:function _getDocScrollTop(){return v.pageYOffset||c.scrollTop||w.scrollTop||y.scrollTop||0}()));if(u.removeChild(i),a)for(s=a.length;s--;)(l=a[s]).scaleX=l.scaleY=0,l.renderTransform(1,l);return e?f.inverse():f}function oa(t,e,n,r){for(var a=e.length,o=2===r?0:r,i=0;i<a;i++)t[o]=parseFloat(e[i][n]),2===r&&(t[o+1]=0),o+=2;return t}function pa(t,e,n){return parseFloat(t._gsap.get(t,e,n||"px"))||0}function qa(t){var e,n=t[0],r=t[1];for(e=2;e<t.length;e+=2)n=t[e]+=n,r=t[e+1]+=r}function ra(t,e,n,r,a,o,i,s,l){return e="cubic"===i.type?[e]:(!1!==i.fromCurrent&&e.unshift(pa(n,r,s),a?pa(n,a,l):0),i.relative&&qa(e),[(a?pointsToSegment:flatPointsToSegment)(e,i.curviness)]),e=o(rt(e,n,i)),at(t,n,r,e,"x",s),a&&at(t,n,a,e,"y",l),cacheRawPathMeasurements(e,i.resolution||(0===i.curviness?20:12))}function sa(t){return t}function ua(t,e,n){var r,a=getGlobalMatrix(t),o=0,i=0;return"svg"===(t.tagName+"").toLowerCase()?(r=t.viewBox.baseVal).width||(r={width:+t.getAttribute("width"),height:+t.getAttribute("height")}):r=e&&t.getBBox&&t.getBBox(),e&&"auto"!==e&&(o=e.push?e[0]*(r?r.width:t.offsetWidth||0):e.x,i=e.push?e[1]*(r?r.height:t.offsetHeight||0):e.y),n.apply(o||i?a.apply({x:o,y:i}):{x:a.e,y:a.f})}function va(t,e,n,r){var a,o=getGlobalMatrix(t.parentNode,!0,!0),i=o.clone().multiply(getGlobalMatrix(e)),s=ua(t,n,o),l=ua(e,r,o),h=l.x,u=l.y;return i.e=i.f=0,"auto"===r&&e.getTotalLength&&"path"===e.tagName.toLowerCase()&&(a=e.getAttribute("d").match(f)||[],h+=(a=i.apply({x:+a[0],y:+a[1]})).x,u+=a.y),a&&(h-=(a=i.apply(e.getBBox())).x,u-=a.y),i.e=h-s.x,i.f=u-s.y,i}var W,g,J,K,tt,o,et="x,translateX,left,marginLeft,xPercent".split(","),nt="y,translateY,top,marginTop,yPercent".split(","),i=Math.PI/180,f=/[-+\.]*\d+\.?(?:e-|e\+)?\d*/g,rt=function _align(t,e,n){var r,a,o,i=n.align,s=n.matrix,l=n.offsetX,h=n.offsetY,u=n.alignOrigin,g=t[0][0],f=t[0][1],c=pa(e,"x"),p=pa(e,"y");return t&&t.length?(i&&("self"===i||(r=K(i)[0]||e)===e?transformRawPath(t,1,0,0,1,c-g,p-f):(u&&!1!==u[2]?W.set(e,{transformOrigin:100*u[0]+"% "+100*u[1]+"%"}):u=[pa(e,"xPercent")/-100,pa(e,"yPercent")/-100],o=(a=va(e,r,u,"auto")).apply({x:g,y:f}),transformRawPath(t,a.a,a.b,a.c,a.d,c+a.e-(o.x-a.e),p+a.f-(o.y-a.f)))),s?transformRawPath(t,s.a,s.b,s.c,s.d,s.e,s.f):(l||h)&&transformRawPath(t,1,0,0,1,l||0,h||0),t):getRawPath("M0,0L0,0")},at=function _addDimensionalPropTween(t,e,n,r,a,o){var i=e._gsap,s=i.harness,l=s&&s.aliases&&s.aliases[n],h=l&&l.indexOf(",")<0?l:n,u=t._pt=new g(t._pt,e,h,0,0,sa,0,i.set(e,h,t));u.u=J(i.get(e,h,o))||0,u.path=r,u.pp=a,t._props.push(h)},a={version:"3.15.1",name:"motionPath",register:function register(t,e,n){J=(W=t).utils.getUnit,K=W.utils.toArray,tt=W.core.getStyleSaver,o=W.core.reverting||function(){},g=n},init:function init(t,e,n){if(!W)return console.warn("Please gsap.registerPlugin(MotionPathPlugin)"),!1;"object"==typeof e&&!e.style&&e.path||(e={path:e});var r,a,o=[],i=e.path,s=e.autoRotate,l=e.unitX,h=e.unitY,u=e.x,g=e.y,f=i[0],c=function _sliceModifier(e,n){return function(t){return e||1!==n?sliceRawPath(t,e,n):t}}(e.start,"end"in e?e.end:1);if(this.rawPaths=o,this.target=t,this.tween=n,this.styles=tt&&tt(t,"transform"),(this.rotate=s||0===s)&&(this.rOffset=parseFloat(s)||0,this.radians=!!e.useRadians,this.rProp=e.rotation||"rotation",this.rSet=t._gsap.set(t,this.rProp,this),this.ru=J(t._gsap.get(t,this.rProp))||0),!Array.isArray(i)||"closed"in i||"number"==typeof f)cacheRawPathMeasurements(r=c(rt(getRawPath(e.path),t,e)),e.resolution),o.push(r),at(this,t,e.x||"x",r,"x",e.unitX||"px"),at(this,t,e.y||"y",r,"y",e.unitY||"px");else{for(a in f)!u&&~et.indexOf(a)?u=a:!g&&~nt.indexOf(a)&&(g=a);for(a in u&&g?o.push(ra(this,oa(oa([],i,u,0),i,g,1),t,u,g,c,e,l||J(i[0][u]),h||J(i[0][g]))):u=g=0,f)a!==u&&a!==g&&o.push(ra(this,oa([],i,a,2),t,a,0,c,e,J(i[0][a])))}n.vars.immediateRender&&this.render(n.progress(),this)},render:function render(t,e){var n=e.rawPaths,r=n.length,a=e._pt;if(e.tween._time||!o()){for(1<t?t=1:t<0&&(t=0);r--;)getPositionOnPath(n[r],t,!r&&e.rotate,n[r]);for(;a;)a.set(a.t,a.p,a.path[a.pp]+a.u,a.d,t),a=a._next;e.rotate&&e.rSet(e.target,e.rProp,n[0].angle*(e.radians?i:1)+e.rOffset+e.ru,e,t)}else e.styles.revert()},getLength:function getLength(t){return cacheRawPathMeasurements(getRawPath(t)).totalLength},sliceRawPath:sliceRawPath,getRawPath:getRawPath,pointsToSegment:pointsToSegment,stringToRawPath:stringToRawPath,rawPathToString:rawPathToString,transformRawPath:transformRawPath,getGlobalMatrix:getGlobalMatrix,getPositionOnPath:getPositionOnPath,cacheRawPathMeasurements:cacheRawPathMeasurements,convertToPath:function convertToPath$1(t,e){return K(t).map(function(t){return convertToPath(t,!1!==e)})},convertCoordinates:function convertCoordinates(t,e,n){var r=getGlobalMatrix(e,!0,!0).multiply(getGlobalMatrix(t));return n?r.apply(n):r},getAlignMatrix:va,getRelativePosition:function getRelativePosition(t,e,n,r){var a=va(t,e,n,r);return{x:a.e,y:a.f}},arrayToRawPath:function arrayToRawPath(t,e){var n=oa(oa([],t,(e=e||{}).x||"x",0),t,e.y||"y",1);return e.relative&&qa(n),["cubic"===e.type?n:pointsToSegment(n,e.curviness)]}};!function _getGSAP(){return W||"undefined"!=typeof window&&(W=window.gsap)&&W.registerPlugin&&W}()||W.registerPlugin(a),t.MotionPathPlugin=a,t.default=a;if (typeof(window)==="undefined"||window!==t){Object.defineProperty(t,"__esModule",{value:!0})} else {delete t.default}});

/* --- Physics2DPlugin.min.js --- */
/*!
 * Physics2DPlugin 3.15.1
 * https://gsap.com
 * 
 * @license Copyright 2026, GreenSock. All rights reserved.
 * Subject to the terms at https://gsap.com/standard-license.
 * @author: Jack Doyle, jack@greensock.com
 */

!function(e,t){"object"==typeof exports&&"undefined"!=typeof module?t(exports):"function"==typeof define&&define.amd?define(["exports"],t):t((e=e||self).window=e.window||{})}(this,function(e){"use strict";function j(){return t||"undefined"!=typeof window&&(t=window.gsap)&&t.registerPlugin&&t}function k(e){return Math.round(1e4*e)/1e4}function l(e){t=e||j(),v||(o=t.utils.getUnit,f=t.core.getStyleSaver,w=t.core.reverting||function(){},v=1)}function m(e,t,i,s,n){var r=e._gsap,a=r.get(e,t);this.p=t,this.set=r.set(e,t),this.s=this.val=parseFloat(a),this.u=o(a)||0,this.vel=i||0,this.v=this.vel/n,s||0===s?(this.acc=s,this.a=this.acc/(n*n)):this.acc=this.a=0}var t,v,o,f,w,u=Math.PI/180,i={version:"3.15.1",name:"physics2D",register:l,init:function init(e,t,i){v||l();var s=this,n=+t.angle||0,r=+t.velocity||0,a=+t.acceleration||0,o=t.xProp||"x",p=t.yProp||"y",c=t.accelerationAngle||0===t.accelerationAngle?+t.accelerationAngle:n;s.styles=f&&f(e,t.xProp&&"x"!==t.xProp?t.xProp+","+t.yProp:"transform"),s.target=e,s.tween=i,s.step=0,s.sps=30,t.gravity&&(a=+t.gravity,c=90),n*=u,c*=u,s.fr=1-(+t.friction||0),s._props.push(o,p),s.xp=new m(e,o,Math.cos(n)*r,Math.cos(c)*a,s.sps),s.yp=new m(e,p,Math.sin(n)*r,Math.sin(c)*a,s.sps),s.skipX=s.skipY=0},render:function render(e,t){var i,s,n,r,a,o,p=t.xp,l=t.yp,c=t.tween,v=t.target,f=t.step,u=t.sps,h=t.fr,d=t.skipX,g=t.skipY,y=c._from?c._dur-c._time:c._time;if(c._time||!w()){if(1===h)n=y*y*.5,i=p.s+p.vel*y+p.acc*n,s=l.s+l.vel*y+l.acc*n;else{for(r=o=(0|(y*=u))-f,o<0&&(p.v=p.vel/u,l.v=l.vel/u,p.val=p.s,l.val=l.s,r=o=(t.step=0)|y),a=y%1*h;o--;)p.v+=p.a,l.v+=l.a,p.v*=h,l.v*=h,p.val+=p.v,l.val+=l.v;i=p.val+p.v*a,s=l.val+l.v*a,t.step+=r}d||p.set(v,p.p,k(i)+p.u),g||l.set(v,l.p,k(s)+l.u)}else t.styles.revert()},kill:function kill(e){this.xp.p===e&&(this.skipX=1),this.yp.p===e&&(this.skipY=1)}};j()&&t.registerPlugin(i),e.Physics2DPlugin=i,e.default=i;if (typeof(window)==="undefined"||window!==e){Object.defineProperty(e,"__esModule",{value:!0})} else {delete e.default}});

/* --- kantor-motion-kit.js --- */
/**
 * KantorMotion & Kantor2D — Deterministic 2D/3D Studio Choreography, Virtual Camera2D & Micro-SFX Kit.
 * Bundled into `gsap.bundle.js` for 100% offline injection into `Scene2D.html` & `Scene3D.html`.
 */
(function () {
    if (typeof window === 'undefined' || !window.gsap) return;
    const gsap = window.gsap;
    const SVG_NS = 'http://www.w3.org/2000/svg';

    const optionalPlugins = [
        window.CustomEase,
        window.CustomWiggle,
        window.CustomBounce,
        window.DrawSVGPlugin,
        window.MorphSVGPlugin,
        window.MotionPathPlugin,
        window.Physics2DPlugin,
    ].filter(Boolean);

    if (optionalPlugins.length > 0) {
        gsap.registerPlugin(...optionalPlugins);
    }

    gsap.ticker.lagSmoothing(0);
    if (window.__HEADLESS_CAPTURE__) {
        // Freeze wall-clock RAF ticker so 4-tab parallel frame capture is 100% deterministic via scrub(tl, localT)
        gsap.ticker.sleep();
    }

    if (window.CustomEase) {
        window.CustomEase.create('kantorSnap', 'M0,0 C0.14,0.88 0.28,1.06 1,1');
        window.CustomEase.create('kantorSmooth', 'M0,0 C0.25,0.1 0.18,1 1,1');
    }
    if (window.CustomWiggle) {
        window.CustomWiggle.create('kantorPainPulse', { wiggles: 6, type: 'easeOut' });
    }

    window.__KANTOR_SFX_EVENTS__ = Array.isArray(window.__KANTOR_SFX_EVENTS__) ? window.__KANTOR_SFX_EVENTS__ : [];
    let autoTimelineCounter = 0;
    let cameraFilterCounter = 0;

    function recordSfxEvent(tlOrIdx, localT, sfxName, gain = 0.14) {
        if (!sfxName || sfxName === false || sfxName === 'none') return;
        const tNum = Number(localT);
        if (!Number.isFinite(tNum) || tNum < 0) return;
        let sceneIndex = 0;
        let isGlobal = false;
        if (typeof tlOrIdx === 'number') {
            sceneIndex = tlOrIdx;
        } else if (tlOrIdx && typeof tlOrIdx === 'object') {
            isGlobal = Boolean(tlOrIdx.__kmGlobal);
            sceneIndex = Number.isInteger(tlOrIdx.__kmSceneIndex) ? tlOrIdx.__kmSceneIndex : 0;
        }
        const safeT = Number(tNum.toFixed(3));
        const minGap = isGlobal ? 1.5 : 1.1;
        const tooClose = window.__KANTOR_SFX_EVENTS__.some(
            (ev) => ev.sceneIndex === sceneIndex && Boolean(ev.isGlobal) === isGlobal && Math.abs(ev.localT - safeT) < minGap
        );
        if (tooClose) return;
        const clampedGain = Math.max(0.05, Math.min(0.18, Number(gain || 0.14)));
        window.__KANTOR_SFX_EVENTS__.push({
            sceneIndex,
            isGlobal,
            localT: safeT,
            sfx: String(sfxName),
            gain: Number(clampedGain.toFixed(3)),
        });
    }

    function captureRest3D(obj) {
        if (!obj || !obj.isObject3D) return null;
        obj.userData = obj.userData || {};
        if (!obj.userData.__kmRest) {
            obj.userData.__kmRest = {
                px: obj.position.x,
                py: obj.position.y,
                pz: obj.position.z,
                sx: obj.scale.x,
                sy: obj.scale.y,
                sz: obj.scale.z,
                rx: obj.rotation.x,
                ry: obj.rotation.y,
                rz: obj.rotation.z,
            };
        }
        return obj.userData.__kmRest;
    }

    const KantorMotion = {
        gsap,

        timeline(opts) {
            const o = Object.assign({}, opts || {});
            const sceneIndex = Number.isInteger(o.sceneIndex) ? o.sceneIndex : autoTimelineCounter++;
            const isGlobal = Boolean(o.global);
            const explicitDefaults = (o.defaults && typeof o.defaults === 'object') ? o.defaults : {};
            // CRITICAL: Never leak timeline-level options (especially `paused: true`!) into child tween `defaults`,
            // otherwise every child tween becomes permanently paused and `scrub(tl, localT)` freezes at t=0!
            const childDefaults = Object.assign({ ease: 'power2.out', duration: 0.6 }, explicitDefaults);
            for (const k of ['ease', 'duration', 'overwrite']) {
                if (o[k] !== undefined && explicitDefaults[k] === undefined) {
                    childDefaults[k] = o[k];
                }
            }
            const tl = gsap.timeline({
                paused: true,
                smoothChildTiming: false,
                defaults: childDefaults,
            });
            tl.__kmSceneIndex = sceneIndex;
            tl.__kmGlobal = isGlobal;
            return tl;
        },

        sfx(tlOrSceneIdx, localT, sfxName, gain = 0.25) {
            recordSfxEvent(tlOrSceneIdx, localT, sfxName, gain);
            return tlOrSceneIdx;
        },

        scrub(tl, localT) {
            if (!tl || typeof tl.totalTime !== 'function') return;
            const total = typeof tl.totalDuration === 'function' ? tl.totalDuration() : 0;
            if (total <= 0) return;
            const clamped = Math.max(0, Math.min(Number(localT) || 0, total));
            if (Math.abs(tl.totalTime() - clamped) < 1e-7) {
                tl.totalTime(clamped > 0 ? Math.max(0, clamped - 0.0001) : Math.min(total, 0.0001), true);
            }
            tl.totalTime(clamped, false);
        },

        ease(easeName, p) {
            const clamped = Math.max(0, Math.min(1, Number(p) || 0));
            const fn = gsap.parseEase(easeName || 'power2.out');
            return fn ? fn(clamped) : clamped;
        },

        createCamera2D(worldTarget, opts = {}) {
            const worldEl = typeof worldTarget === 'string' ? document.querySelector(worldTarget) : worldTarget;
            const vw = opts.viewportWidth || 1080;
            const vh = opts.viewportHeight || 1920;
            const cx = vw * 0.5;
            const cy = vh * 0.5;

            let blurNode = null;
            let filterId = '';
            const ownerSvg = worldEl && worldEl.ownerSVGElement ? worldEl.ownerSVGElement : null;
            if (ownerSvg && typeof document !== 'undefined') {
                filterId = `km-whip-blur-${++cameraFilterCounter}`;
                let defs = ownerSvg.querySelector('defs');
                if (!defs) {
                    defs = document.createElementNS(SVG_NS, 'defs');
                    ownerSvg.insertBefore(defs, ownerSvg.firstChild);
                }
                const flt = document.createElementNS(SVG_NS, 'filter');
                flt.setAttribute('id', filterId);
                flt.setAttribute('x', '-35%');
                flt.setAttribute('y', '-35%');
                flt.setAttribute('width', '170%');
                flt.setAttribute('height', '170%');
                blurNode = document.createElementNS(SVG_NS, 'feGaussianBlur');
                blurNode.setAttribute('in', 'SourceGraphic');
                blurNode.setAttribute('stdDeviation', '0,0');
                flt.appendChild(blurNode);
                defs.appendChild(flt);
            }

            const state = {
                x: opts.x !== undefined ? opts.x : cx,
                y: opts.y !== undefined ? opts.y : cy,
                zoom: opts.zoom !== undefined ? opts.zoom : 1.0,
                rot: opts.rot || 0,
                punchScale: 1.0,
                driftX: 0,
                driftY: 0,
                driftZoom: 0,
                driftRot: 0,
                shakePhase: 0,
                shakeAmp: 0,
                blurX: 0,
                blurY: 0,
            };

            const apply = () => {
                if (!worldEl) return;
                const sx = state.shakeAmp > 0.05 ? Math.sin(state.shakePhase * 31.4) * state.shakeAmp : 0;
                const sy = state.shakeAmp > 0.05 ? Math.cos(state.shakePhase * 27.1) * state.shakeAmp * 0.78 : 0;
                const sr = state.shakeAmp > 0.05 ? Math.sin(state.shakePhase * 23.7) * (state.shakeAmp * 0.045) : 0;
                const z = Math.max(0.08, (state.zoom + state.driftZoom) * state.punchScale);
                const tx = (cx + sx).toFixed(2);
                const ty = (cy + sy).toFixed(2);
                const rot = (state.rot + state.driftRot + sr).toFixed(3);
                const wx = (-(state.x + state.driftX)).toFixed(2);
                const wy = (-(state.y + state.driftY)).toFixed(2);

                if (ownerSvg) {
                    worldEl.setAttribute(
                        'transform',
                        `translate(${tx} ${ty}) scale(${z.toFixed(4)}) rotate(${rot}) translate(${wx} ${wy})`
                    );
                    if (blurNode) {
                        const bx = Math.max(0, state.blurX);
                        const by = Math.max(0, state.blurY);
                        if (bx > 0.35 || by > 0.35) {
                            blurNode.setAttribute('stdDeviation', `${bx.toFixed(1)},${by.toFixed(1)}`);
                            worldEl.setAttribute('filter', `url(#${filterId})`);
                        } else if (worldEl.hasAttribute('filter')) {
                            worldEl.removeAttribute('filter');
                        }
                    }
                } else if (worldEl.style) {
                    worldEl.style.transformOrigin = '0 0';
                    worldEl.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(${z.toFixed(4)}) rotate(${rot}deg) translate3d(${wx}px, ${wy}px, 0)`;
                }
            };
            apply();

            return {
                state,
                apply,

                set(arg1, arg2, zoom = 1.0, rot = 0) {
                    if (arg1 && typeof arg1.to === 'function' && arg2 && typeof arg2 === 'object') {
                        const tl = arg1;
                        const o = arg2;
                        const at = typeof zoom === 'number' ? zoom : 0;
                        if (at <= 0) {
                            if (o.x !== undefined) state.x = Number(o.x);
                            if (o.y !== undefined) state.y = Number(o.y);
                            if (o.zoom !== undefined) state.zoom = Number(o.zoom);
                            if (o.rot !== undefined) state.rot = Number(o.rot);
                            apply();
                        }
                        tl.set(
                            state,
                            Object.assign(
                                {},
                                o.x !== undefined ? { x: Number(o.x) } : {},
                                o.y !== undefined ? { y: Number(o.y) } : {},
                                o.zoom !== undefined ? { zoom: Number(o.zoom) } : {},
                                o.rot !== undefined ? { rot: Number(o.rot) } : {},
                                { onComplete: apply }
                            ),
                            at
                        );
                        return this;
                    }
                    if (arg1 && typeof arg1 === 'object') {
                        if (arg1.x !== undefined) state.x = Number(arg1.x);
                        if (arg1.y !== undefined) state.y = Number(arg1.y);
                        if (arg1.zoom !== undefined) state.zoom = Number(arg1.zoom);
                        if (arg1.rot !== undefined) state.rot = Number(arg1.rot);
                        apply();
                        return this;
                    }
                    state.x = Number(arg1 || 0);
                    state.y = Number(arg2 || 0);
                    state.zoom = Number(zoom || 1.0);
                    state.rot = Number(rot || 0);
                    apply();
                    return this;
                },

                panTo(tl, xOrOpts, y, zoom = null, at = 0, moveOpts = {}) {
                    if (!tl) return this;
                    let tx = xOrOpts;
                    let ty = y;
                    let tz = zoom;
                    let tAt = at;
                    let optsObj = moveOpts || {};
                    if (typeof xOrOpts === 'number' && y && typeof y === 'object') {
                        // Support (tl, at, { x, y, zoom, duration, ease, rot, sfx }) order seamlessly
                        optsObj = y;
                        tAt = xOrOpts;
                        tx = optsObj.x ?? state.x;
                        ty = optsObj.y ?? state.y;
                        tz = optsObj.zoom !== undefined ? optsObj.zoom : null;
                    } else if (xOrOpts && typeof xOrOpts === 'object') {
                        optsObj = xOrOpts;
                        tx = optsObj.x ?? state.x;
                        ty = optsObj.y ?? state.y;
                        tz = optsObj.zoom !== undefined ? optsObj.zoom : null;
                        tAt = typeof y === 'number' ? y : (optsObj.at ?? 0);
                    }
                    const dur = optsObj.duration ?? 0.95;
                    const numX = Number(tx);
                    const numY = Number(ty);
                    const targetX = Number.isFinite(numX) ? numX : state.x;
                    const targetY = Number.isFinite(numY) ? numY : state.y;
                    const hasZoom = tz !== null && tz !== undefined && Number.isFinite(Number(tz));
                    const targetZ = hasZoom ? Math.max(0.08, Number(tz)) : state.zoom;
                    const hasRot = optsObj.rot !== undefined && Number.isFinite(Number(optsObj.rot));
                    const targetRot = hasRot ? Number(optsObj.rot) : state.rot;

                    // Hyperbolic Van Wijk & Nuij zoom-pan coupling: keeps zoomed target dead-center without edge swing!
                    const proxy = { u: 0 };
                    let startX = state.x;
                    let startY = state.y;
                    let startZ = state.zoom;
                    let startRot = state.rot;
                    let captured = false;

                    tl.to(proxy, {
                        u: 1,
                        duration: dur,
                        ease: optsObj.ease || 'power3.inOut',
                        onStart() {
                            startX = state.x;
                            startY = state.y;
                            startZ = Math.max(0.08, state.zoom);
                            startRot = state.rot;
                            captured = true;
                        },
                        onUpdate() {
                            if (!captured) {
                                startX = state.x;
                                startY = state.y;
                                startZ = Math.max(0.08, state.zoom);
                                startRot = state.rot;
                                captured = true;
                            }
                            const p = Math.max(0, Math.min(1, proxy.u));
                            const ratio = targetZ / startZ;
                            if (Math.abs(ratio - 1) > 0.08) {
                                const zCur = startZ * Math.pow(ratio, p);
                                const inv0 = 1 / startZ;
                                const inv1 = 1 / targetZ;
                                const alpha = Math.abs(inv1 - inv0) > 1e-6 ? (inv0 - 1 / zCur) / (inv0 - inv1) : p;
                                state.x = startX + (targetX - startX) * alpha;
                                state.y = startY + (targetY - startY) * alpha;
                                state.zoom = zCur;
                            } else {
                                state.x = startX + (targetX - startX) * p;
                                state.y = startY + (targetY - startY) * p;
                                state.zoom = startZ + (targetZ - startZ) * p;
                            }
                            if (hasRot) state.rot = startRot + (targetRot - startRot) * p;
                            apply();
                        },
                    }, tAt);
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.20);
                    }
                    return this;
                },

                zoomTo(tl, zoomOrOpts, at = 0, zoomOpts = {}) {
                    if (!tl) return this;
                    let tz = zoomOrOpts;
                    let tAt = at;
                    let optsObj = zoomOpts || {};
                    if (typeof zoomOrOpts === 'number' && at && typeof at === 'object') {
                        // Support (tl, at, { zoom, duration, ease, sfx }) order seamlessly
                        optsObj = at;
                        tAt = zoomOrOpts;
                        tz = optsObj.zoom ?? 1.0;
                    } else if (zoomOrOpts && typeof zoomOrOpts === 'object') {
                        optsObj = zoomOrOpts;
                        tz = optsObj.zoom ?? 1.0;
                        tAt = typeof at === 'number' ? at : (optsObj.at ?? 0);
                    }
                    const numZ = Number(tz);
                    tl.to(
                        state,
                        {
                            zoom: Number.isFinite(numZ) ? numZ : state.zoom,
                            duration: optsObj.duration ?? 0.8,
                            ease: optsObj.ease || 'power2.inOut',
                            onUpdate: apply,
                        },
                        tAt
                    );
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.20);
                    }
                    return this;
                },

                follow(tl, waypoints = [], followOpts = {}) {
                    if (!tl || !Array.isArray(waypoints) || waypoints.length === 0) return this;
                    const first = waypoints[0];
                    if (Number(first.at || 0) === 0) {
                        if (first.x !== undefined) state.x = Number(first.x);
                        if (first.y !== undefined) state.y = Number(first.y);
                        if (first.zoom !== undefined) state.zoom = Number(first.zoom);
                        apply();
                    }
                    for (let i = 1; i < waypoints.length; i += 1) {
                        const prev = waypoints[i - 1];
                        const wp = waypoints[i];
                        const sAt = Number(prev.at || 0);
                        const eAt = Number(wp.at ?? (sAt + 1.5));
                        const segDur = Math.max(0.05, eAt - sAt);
                        const vars = {
                            duration: segDur,
                            ease: wp.ease || followOpts.ease || 'sine.inOut',
                            onUpdate: apply,
                        };
                        if (wp.x !== undefined) vars.x = Number(wp.x);
                        if (wp.y !== undefined) vars.y = Number(wp.y);
                        if (wp.zoom !== undefined) vars.zoom = Number(wp.zoom);
                        if (wp.rot !== undefined) vars.rot = Number(wp.rot);
                        tl.to(state, vars, sAt);
                        if (wp.sfx) {
                            recordSfxEvent(tl, sAt, wp.sfx, wp.gain || 0.22);
                        }
                    }
                    return this;
                },

                whipPan(tl, toXOrOpts, toY, toZoom = null, at = 0, whipOpts = {}) {
                    if (!tl) return this;
                    let tx = toXOrOpts;
                    let ty = toY;
                    let tz = toZoom;
                    let tAt = at;
                    let optsObj = whipOpts || {};
                    if (toXOrOpts && typeof toXOrOpts === 'object') {
                        optsObj = toXOrOpts;
                        tx = optsObj.x ?? state.x;
                        ty = optsObj.y ?? state.y;
                        tz = optsObj.zoom !== undefined ? optsObj.zoom : null;
                        tAt = typeof toY === 'number' ? toY : (optsObj.at ?? 0);
                    }
                    const dur = optsObj.duration ?? 0.28;
                    const peakBlur = optsObj.blur ?? 24;
                    const dx = Math.abs(Number(tx) - state.x);
                    const dy = Math.abs(Number(ty) - state.y);
                    const horiz = optsObj.axis ? optsObj.axis === 'x' : (dx >= dy);
                    const vars = {
                        x: Number(tx),
                        y: Number(ty),
                        duration: dur,
                        ease: optsObj.ease || 'expo.inOut',
                        onUpdate: apply,
                    };
                    if (tz !== null && tz !== undefined) vars.zoom = Number(tz);
                    tl.to(state, vars, tAt);
                    tl.fromTo(
                        state,
                        { blurX: 0, blurY: 0 },
                        {
                            blurX: horiz ? peakBlur : Math.max(4, peakBlur * 0.35),
                            blurY: horiz ? Math.max(4, peakBlur * 0.35) : peakBlur,
                            duration: dur * 0.48,
                            ease: 'power2.in',
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    tl.to(
                        state,
                        {
                            blurX: 0,
                            blurY: 0,
                            duration: dur * 0.52,
                            ease: 'power2.out',
                            onUpdate: apply,
                        },
                        tAt + dur * 0.48
                    );
                    const sfxName = optsObj.sfx !== undefined ? optsObj.sfx : 'whip_whoosh';
                    recordSfxEvent(tl, tAt, sfxName, optsObj.gain || 0.24);
                    return this;
                },

                shake(tl, atOrOpts = 0, shakeOpts = {}) {
                    if (!tl) return this;
                    let tAt = atOrOpts;
                    let optsObj = shakeOpts || {};
                    if (atOrOpts && typeof atOrOpts === 'object') {
                        optsObj = atOrOpts;
                        tAt = typeof shakeOpts === 'number' ? shakeOpts : (optsObj.at ?? 0);
                    }
                    const dur = optsObj.duration ?? 0.48;
                    const amp = optsObj.intensity ?? 18;
                    tl.fromTo(
                        state,
                        { shakeAmp: amp, shakePhase: 0 },
                        {
                            shakeAmp: 0,
                            shakePhase: dur * 4.0,
                            duration: dur,
                            ease: 'power2.out',
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    const sfxName = optsObj.sfx !== undefined ? optsObj.sfx : 'earth_rumble';
                    recordSfxEvent(tl, tAt, sfxName, optsObj.gain || 0.25);
                    return this;
                },

                punchZoom(tl, atOrOpts = 0, punchOpts = {}) {
                    if (!tl) return this;
                    let tAt = atOrOpts;
                    let optsObj = punchOpts || {};
                    if (atOrOpts && typeof atOrOpts === 'object') {
                        optsObj = atOrOpts;
                        tAt = typeof punchOpts === 'number' ? punchOpts : (optsObj.at ?? 0);
                    }
                    const amount = Number(optsObj.amount ?? 0.085);
                    const dur = Number(optsObj.duration ?? 0.34);
                    const peak = 1.0 + amount;
                    tl.fromTo(
                        state,
                        { punchScale: 1.0 },
                        {
                            punchScale: peak,
                            duration: dur * 0.32,
                            ease: 'power2.out',
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    tl.to(
                        state,
                        {
                            punchScale: 1.0,
                            duration: dur * 0.68,
                            ease: 'back.out(1.6)',
                            onUpdate: apply,
                        },
                        tAt + dur * 0.32
                    );
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.24);
                    }
                    return this;
                },

                drift(tl, atOrOpts = 0, durOrOpts = 3.5, driftOpts = {}) {
                    if (!tl) return this;
                    let tAt = atOrOpts;
                    let dur = durOrOpts;
                    let optsObj = driftOpts || {};
                    if (atOrOpts && typeof atOrOpts === 'object') {
                        optsObj = atOrOpts;
                        tAt = Number(optsObj.at ?? 0);
                        dur = Number(optsObj.duration ?? 3.5);
                    } else if (durOrOpts && typeof durOrOpts === 'object') {
                        optsObj = durOrOpts;
                        dur = Number(optsObj.duration ?? 3.5);
                    }
                    const dx = Number(optsObj.dx ?? 12);
                    const dy = Number(optsObj.dy ?? -10);
                    const dZoom = Number(optsObj.dZoom ?? 0.045);
                    const dRot = Number(optsObj.dRot ?? 0.35);
                    const ease = optsObj.ease || 'sine.inOut';
                    tl.fromTo(
                        state,
                        { driftX: 0, driftY: 0, driftZoom: 0, driftRot: 0 },
                        {
                            driftX: dx,
                            driftY: dy,
                            driftZoom: dZoom,
                            driftRot: dRot,
                            duration: Math.max(0.2, Number(dur) || 3.5),
                            ease,
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    return this;
                },

                dollyZoom(tl, targetOpts = {}, at = 0) {
                    if (!tl) return this;
                    let optsObj = targetOpts;
                    let tAt = at;
                    if (typeof targetOpts === 'number' && at && typeof at === 'object') {
                        // Support (tl, at, { x, y, zoom, duration, ease, blur, sfx }) order seamlessly
                        optsObj = at;
                        tAt = targetOpts;
                    }
                    if (!optsObj || typeof optsObj !== 'object') return this;
                    tAt = typeof tAt === 'number' ? tAt : (optsObj.at ?? 0);
                    const dur = Number(optsObj.duration ?? 1.4);
                    const vars = {
                        duration: dur,
                        ease: optsObj.ease || 'power2.inOut',
                        onUpdate: apply,
                    };
                    if (optsObj.x !== undefined && Number.isFinite(Number(optsObj.x))) vars.x = Number(optsObj.x);
                    if (optsObj.y !== undefined && Number.isFinite(Number(optsObj.y))) vars.y = Number(optsObj.y);
                    if (optsObj.zoom !== undefined && Number.isFinite(Number(optsObj.zoom))) vars.zoom = Number(optsObj.zoom);
                    if (optsObj.rot !== undefined && Number.isFinite(Number(optsObj.rot))) vars.rot = Number(optsObj.rot);
                    tl.to(state, vars, tAt);
                    if (optsObj.blur && Number(optsObj.blur) > 0) {
                        const b = Number(optsObj.blur);
                        tl.fromTo(
                            state,
                            { blurX: 0, blurY: 0 },
                            { blurX: b, blurY: b, duration: dur * 0.4, ease: 'sine.in', immediateRender: false, onUpdate: apply },
                            tAt
                        );
                        tl.to(
                            state,
                            { blurX: 0, blurY: 0, duration: dur * 0.6, ease: 'sine.out', onUpdate: apply },
                            tAt + dur * 0.4
                        );
                    }
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.22);
                    }
                    return this;
                },

                getState() {
                    return { x: state.x, y: state.y, zoom: state.zoom, rot: state.rot };
                },
            };
        },

        popIn3D(tl, obj, at = 0, opts = {}) {
            if (!tl || !obj || !obj.isObject3D) return tl;
            const rest = captureRest3D(obj);
            const dur = opts.duration ?? 0.56;
            const ease = opts.ease || 'back.out(1.55)';
            const fromScale = opts.fromScale ?? 0.001;
            const fromYOffset = opts.fromYOffset ?? -0.22;
            const fromXOffset = opts.fromXOffset ?? 0;

            tl.fromTo(
                obj.scale,
                {
                    x: rest.sx * fromScale,
                    y: rest.sy * fromScale,
                    z: rest.sz * fromScale,
                },
                {
                    x: rest.sx,
                    y: rest.sy,
                    z: rest.sz,
                    duration: dur,
                    ease,
                    immediateRender: true,
                },
                at
            );

            if (fromYOffset !== 0 || fromXOffset !== 0) {
                tl.fromTo(
                    obj.position,
                    {
                        x: rest.px + fromXOffset,
                        y: rest.py + fromYOffset,
                    },
                    {
                        x: rest.px,
                        y: rest.py,
                        duration: dur,
                        ease: 'power3.out',
                        immediateRender: true,
                    },
                    at
                );
            }

            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.14);
            return tl;
        },

        stagger3D(tl, objects, at = 0.15, opts = {}) {
            if (!tl || !Array.isArray(objects) || objects.length === 0) return tl;
            const step = opts.stagger ?? 0.09;
            objects.forEach((obj, idx) => {
                if (obj && obj.isObject3D) {
                    const itemOpts = Object.assign({}, opts, {
                        sfx: opts.sfx !== undefined ? (idx === 0 || step >= 0.35 ? opts.sfx : false) : (idx === 0 ? 'soft_pop' : false),
                    });
                    KantorMotion.popIn3D(tl, obj, at + idx * step, itemOpts);
                }
            });
            return tl;
        },

        to3D(tl, obj, props = {}, at = '>') {
            if (!tl || !obj || !obj.isObject3D) return tl;
            const dur = props.duration ?? 0.7;
            const ease = props.ease || 'power2.inOut';
            const rawAt = at;

            const posVars = {};
            if (props.x !== undefined) posVars.x = props.x;
            if (props.y !== undefined) posVars.y = props.y;
            if (props.z !== undefined) posVars.z = props.z;
            if (Object.keys(posVars).length > 0) {
                tl.to(obj.position, Object.assign({ duration: dur, ease }, posVars), at);
                at = '<';
            }

            const scaleVars = {};
            if (props.scale !== undefined) {
                scaleVars.x = props.scale;
                scaleVars.y = props.scale;
                scaleVars.z = props.scale;
            }
            if (props.sx !== undefined) scaleVars.x = props.sx;
            if (props.sy !== undefined) scaleVars.y = props.sy;
            if (props.sz !== undefined) scaleVars.z = props.sz;
            if (Object.keys(scaleVars).length > 0) {
                tl.to(obj.scale, Object.assign({ duration: dur, ease }, scaleVars), at);
                at = '<';
            }

            const rotVars = {};
            if (props.rx !== undefined) rotVars.x = props.rx;
            if (props.ry !== undefined) rotVars.y = props.ry;
            if (props.rz !== undefined) rotVars.z = props.rz;
            if (Object.keys(rotVars).length > 0) {
                tl.to(obj.rotation, Object.assign({ duration: dur, ease }, rotVars), at);
            }

            if (props.sfx && typeof rawAt === 'number') {
                recordSfxEvent(tl, rawAt, props.sfx, props.gain || 0.22);
            }
            return tl;
        },

        glideCamera3D(tl, camera, waypoints = [], opts = {}) {
            if (!tl || !camera || !Array.isArray(waypoints) || waypoints.length === 0) return null;
            const first = waypoints[0];
            const breathAmp = opts.breath === false ? 0 : Number(opts.breath ?? 0.032);
            const rig = {
                px: first.pos ? first.pos[0] : camera.position.x,
                py: first.pos ? first.pos[1] : camera.position.y,
                pz: first.pos ? first.pos[2] : camera.position.z,
                lx: first.look ? first.look[0] : 0,
                ly: first.look ? first.look[1] : 0.45,
                lz: first.look ? first.look[2] : 0,
                shakeAmp: 0,
                shakePhase: 0,
                breathPhase: 0,
            };
            const applyRig = () => {
                const bx = breathAmp > 0 ? Math.sin(rig.breathPhase * 1.7) * breathAmp : 0;
                const by = breathAmp > 0 ? Math.cos(rig.breathPhase * 1.3) * (breathAmp * 0.65) : 0;
                const sx = rig.shakeAmp > 0.002 ? Math.sin(rig.shakePhase * 34.0) * rig.shakeAmp : 0;
                const sy = rig.shakeAmp > 0.002 ? Math.cos(rig.shakePhase * 29.0) * rig.shakeAmp * 0.8 : 0;
                camera.position.set(rig.px + bx + sx, rig.py + by + sy, rig.pz);
                camera.lookAt(rig.lx, rig.ly, rig.lz);
            };
            applyRig();

            let maxEndAt = 0;
            for (let i = 1; i < waypoints.length; i += 1) {
                const prev = waypoints[i - 1];
                const wp = waypoints[i];
                const startAt = Number(prev.at || 0);
                const endAt = Number(wp.at ?? (startAt + 3.0));
                if (endAt > maxEndAt) maxEndAt = endAt;
                const segDur = Math.max(0.05, endAt - startAt);
                tl.to(
                    rig,
                    {
                        px: wp.pos ? wp.pos[0] : rig.px,
                        py: wp.pos ? wp.pos[1] : rig.py,
                        pz: wp.pos ? wp.pos[2] : rig.pz,
                        lx: wp.look ? wp.look[0] : rig.lx,
                        ly: wp.look ? wp.look[1] : rig.ly,
                        lz: wp.look ? wp.look[2] : rig.lz,
                        duration: segDur,
                        ease: wp.ease || (segDur <= 0.85 ? 'power3.inOut' : (opts.ease || 'sine.inOut')),
                        onUpdate: applyRig,
                    },
                    startAt
                );
                if (wp.sfx) {
                    recordSfxEvent(tl, startAt, wp.sfx, wp.gain || 0.21);
                } else if (segDur <= 0.65 && startAt >= 0.4) {
                    recordSfxEvent(tl, startAt, 'whip_whoosh', 0.18);
                }
            }
            if (breathAmp > 0 && maxEndAt > 0.5) {
                tl.to(rig, { breathPhase: maxEndAt * 1.1, duration: maxEndAt, ease: 'none', onUpdate: applyRig }, 0);
            }
            const handle = {
                rig,
                applyRig,
                shake(at = 0, shakeOpts = {}) {
                    return KantorMotion.shakeCamera3D(tl, handle, at, shakeOpts);
                },
                punchZoom(at = 0, punchOpts = {}) {
                    return KantorMotion.punchZoom3D(tl, camera, at, punchOpts);
                },
            };
            return handle;
        },

        shakeCamera3D(tl, rigHandleOrCam, at = 0, opts = {}) {
            if (!tl || !rigHandleOrCam) return tl;
            const dur = Number(opts.duration ?? 0.45);
            const intensity = Number(opts.intensity ?? 0.14);
            if (rigHandleOrCam.rig && typeof rigHandleOrCam.applyRig === 'function') {
                tl.fromTo(
                    rigHandleOrCam.rig,
                    { shakeAmp: intensity, shakePhase: 0 },
                    {
                        shakeAmp: 0,
                        shakePhase: dur * 4.2,
                        duration: dur,
                        ease: 'power2.out',
                        immediateRender: false,
                        onUpdate: rigHandleOrCam.applyRig,
                    },
                    at
                );
            } else if (rigHandleOrCam.position) {
                const base = { x: rigHandleOrCam.position.x, y: rigHandleOrCam.position.y };
                const proxy = { amp: intensity, ph: 0 };
                tl.fromTo(
                    proxy,
                    { amp: intensity, ph: 0 },
                    {
                        amp: 0,
                        ph: dur * 4.2,
                        duration: dur,
                        ease: 'power2.out',
                        immediateRender: false,
                        onUpdate: () => {
                            rigHandleOrCam.position.x = base.x + Math.sin(proxy.ph * 34.0) * proxy.amp;
                            rigHandleOrCam.position.y = base.y + Math.cos(proxy.ph * 29.0) * proxy.amp * 0.78;
                        },
                    },
                    at
                );
            }
            const sfxName = opts.sfx !== undefined ? opts.sfx : 'earth_rumble';
            if (sfxName) recordSfxEvent(tl, at, sfxName, opts.gain || 0.24);
            return tl;
        },

        punchZoom3D(tl, camera, at = 0, opts = {}) {
            if (!tl || !camera || typeof camera.fov !== 'number') return tl;
            const baseFov = Number(opts.baseFov ?? camera.fov);
            const fovDelta = Number(opts.fovDelta ?? 5.5);
            const dur = Number(opts.duration ?? 0.36);
            const updateProj = () => {
                if (typeof camera.updateProjectionMatrix === 'function') camera.updateProjectionMatrix();
            };
            tl.fromTo(
                camera,
                { fov: baseFov },
                { fov: Math.max(18, baseFov - fovDelta), duration: dur * 0.32, ease: 'power2.out', immediateRender: false, onUpdate: updateProj },
                at
            );
            tl.to(
                camera,
                { fov: baseFov, duration: dur * 0.68, ease: 'back.out(1.6)', onUpdate: updateProj },
                at + dur * 0.32
            );
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.23);
            return tl;
        },

        createBurst3D(scene, tl, at = 0, opts = {}) {
            if (!scene || !tl || !window.THREE) return null;
            const THREE = window.THREE;
            const count = Math.max(6, Math.min(80, Number(opts.count ?? 28)));
            const origin = opts.origin || [0, 0.5, 0];
            const color = opts.color ?? 0xfbbf24;
            const spread = Number(opts.spread ?? 1.4);
            const gravity = Number(opts.gravity ?? 2.2);
            const size = Number(opts.size ?? 0.075);
            const dur = Number(opts.duration ?? 0.95);
            const grp = new THREE.Group();
            grp.position.set(origin[0] || 0, origin[1] || 0, origin[2] || 0);
            scene.add(grp);

            const geo = opts.shape === 'box' ? new THREE.BoxGeometry(size, size, size) : new THREE.SphereGeometry(size * 0.65, 8, 8);
            const mat = new THREE.MeshStandardMaterial({
                color,
                emissive: opts.emissive ?? color,
                emissiveIntensity: opts.emissiveIntensity ?? 0.45,
                roughness: 0.35,
                transparent: true,
                opacity: 0,
            });
            const items = [];
            let seed = Math.abs(Math.floor((origin[0] * 73 + origin[1] * 131 + at * 997) * 100)) + 17;
            const nextRand = () => {
                seed = (seed * 1664525 + 1013904223) % 4294967296;
                return seed / 4294967296;
            };
            for (let i = 0; i < count; i += 1) {
                const m = new THREE.Mesh(geo, mat);
                const theta = nextRand() * Math.PI * 2;
                const phi = (nextRand() * 0.7 + 0.15) * Math.PI;
                const spd = (0.45 + nextRand() * 0.75) * spread;
                items.push({
                    mesh: m,
                    vx: Math.sin(phi) * Math.cos(theta) * spd,
                    vy: Math.abs(Math.cos(phi)) * spd * 1.15 + 0.35,
                    vz: Math.sin(phi) * Math.sin(theta) * spd,
                    sc: 0.55 + nextRand() * 0.85,
                });
                grp.add(m);
            }
            const proxy = { p: 0 };
            const updateBurst = () => {
                const p = proxy.p;
                const visible = p > 0.002 && p < 0.998;
                grp.visible = visible;
                mat.opacity = visible ? Math.max(0, 1.0 - Math.pow(p, 1.6)) : 0;
                const tSec = p * dur;
                for (let i = 0; i < items.length; i += 1) {
                    const it = items[i];
                    it.mesh.position.set(it.vx * tSec, it.vy * tSec - 0.5 * gravity * tSec * tSec, it.vz * tSec);
                    const sc = Math.max(0.01, it.sc * (1.0 - p * 0.65));
                    it.mesh.scale.setScalar(sc);
                }
            };
            updateBurst();
            tl.fromTo(proxy, { p: 0 }, { p: 1, duration: dur, ease: 'none', immediateRender: false, onUpdate: updateBurst }, at);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.22);
            return grp;
        },

        createShockwave3D(scene, tl, at = 0, opts = {}) {
            if (!scene || !tl || !window.THREE) return null;
            const THREE = window.THREE;
            const origin = opts.origin || [0, 0.2, 0];
            const color = opts.color ?? 0x38bdf8;
            const maxScale = Number(opts.maxScale ?? 2.6);
            const dur = Number(opts.duration ?? 0.65);
            const ringGeo = new THREE.TorusGeometry(0.45, 0.035, 12, 48);
            const ringMat = new THREE.MeshBasicMaterial({ color, transparent: true, opacity: 0, depthWrite: false });
            const ring = new THREE.Mesh(ringGeo, ringMat);
            ring.position.set(origin[0] || 0, origin[1] || 0, origin[2] || 0);
            ring.rotation.x = opts.rotX !== undefined ? opts.rotX : Math.PI * 0.5;
            scene.add(ring);

            const proxy = { p: 0 };
            const updateRing = () => {
                const p = proxy.p;
                ring.visible = p > 0.002 && p < 0.995;
                const s = 0.2 + p * maxScale;
                ring.scale.set(s, s, s);
                ringMat.opacity = ring.visible ? (1.0 - p) * 0.85 : 0;
            };
            updateRing();
            tl.fromTo(proxy, { p: 0 }, { p: 1, duration: dur, ease: 'power2.out', immediateRender: false, onUpdate: updateRing }, at);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.22);
            return ring;
        },

        createWeatherParticles3D(scene, tl, opts = {}) {
            if (!scene || !tl || !window.THREE) return null;
            const THREE = window.THREE;
            const preset = String(opts.preset || 'dust').toLowerCase();
            const count = Math.max(20, Math.min(260, Number(opts.count ?? (preset === 'rain' ? 140 : 75))));
            const bounds = opts.bounds || { x: 7, y: 6, z: 5 };
            const dur = Number(opts.duration ?? 8.0);
            const at = Number(opts.at ?? 0);
            const colorMap = {
                rain: 0x93c5fd,
                snow: 0xf8fafc,
                embers: 0xf97316,
                bubbles: 0x67e8f9,
                sparks: 0xfde047,
                dust: 0xe2e8f0,
            };
            const color = opts.color ?? (colorMap[preset] || 0xe2e8f0);
            const positions = new Float32Array(count * 3);
            const base = [];
            let seed = 4242 + count * 19;
            const rand = () => {
                seed = (seed * 1664525 + 1013904223) % 4294967296;
                return seed / 4294967296;
            };
            for (let i = 0; i < count; i += 1) {
                const bx = (rand() - 0.5) * bounds.x;
                const by = (rand() - 0.5) * bounds.y + 0.6;
                const bz = (rand() - 0.5) * bounds.z;
                const spd = 0.65 + rand() * 0.8;
                const ph = rand() * Math.PI * 2;
                base.push({ bx, by, bz, spd, ph });
                positions[i * 3] = bx;
                positions[i * 3 + 1] = by;
                positions[i * 3 + 2] = bz;
            }
            const geo = new THREE.BufferGeometry();
            geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
            const mat = new THREE.PointsMaterial({
                color,
                size: Number(opts.size ?? (preset === 'rain' ? 0.05 : 0.075)),
                transparent: true,
                opacity: Number(opts.opacity ?? 0.68),
                depthWrite: false,
            });
            const points = new THREE.Points(geo, mat);
            scene.add(points);

            const proxy = { t: 0 };
            const updateWeather = () => {
                const t = proxy.t;
                const arr = geo.attributes.position.array;
                const halfY = bounds.y * 0.5;
                for (let i = 0; i < count; i += 1) {
                    const b = base[i];
                    let x = b.bx;
                    let y = b.by;
                    const z = b.bz;
                    if (preset === 'rain') {
                        y = (((b.by - t * 6.5 * b.spd) + halfY) % bounds.y + bounds.y) % bounds.y - halfY + 0.6;
                        x = b.bx - ((t * 1.1 * b.spd) % 1.4);
                    } else if (preset === 'snow') {
                        y = (((b.by - t * 1.15 * b.spd) + halfY) % bounds.y + bounds.y) % bounds.y - halfY + 0.6;
                        x = b.bx + Math.sin(t * 1.9 + b.ph) * 0.35;
                    } else if (preset === 'embers' || preset === 'bubbles' || preset === 'sparks') {
                        y = (((b.by + t * 1.45 * b.spd) + halfY) % bounds.y + bounds.y) % bounds.y - halfY + 0.6;
                        x = b.bx + Math.sin(t * 2.4 + b.ph) * 0.28;
                    } else {
                        y = b.by + Math.sin(t * 0.9 + b.ph) * 0.26;
                        x = b.bx + Math.cos(t * 0.7 + b.ph) * 0.24;
                    }
                    arr[i * 3] = x;
                    arr[i * 3 + 1] = y;
                    arr[i * 3 + 2] = z;
                }
                geo.attributes.position.needsUpdate = true;
            };
            updateWeather();
            tl.fromTo(proxy, { t: 0 }, { t: dur, duration: dur, ease: 'none', immediateRender: false, onUpdate: updateWeather }, at);
            return points;
        },

        popIn2D(tl, targets, at = 0, opts = {}) {
            if (!tl || !targets) return tl;
            tl.fromTo(
                targets,
                {
                    opacity: 0,
                    scale: opts.fromScale ?? 0.78,
                    y: opts.fromY ?? 22,
                    x: opts.fromX ?? 0,
                    transformOrigin: opts.origin || '50% 50%',
                },
                {
                    opacity: 1,
                    scale: 1,
                    y: 0,
                    x: 0,
                    duration: opts.duration ?? 0.52,
                    stagger: opts.stagger ?? 0.09,
                    ease: opts.ease || 'back.out(1.5)',
                    immediateRender: true,
                },
                at
            );
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.13);
            return tl;
        },

        draw2D(tl, targets, at = 0, opts = {}) {
            if (!tl || !targets) return tl;
            if (window.DrawSVGPlugin) {
                tl.fromTo(
                    targets,
                    { drawSVG: opts.from || '0%' },
                    {
                        drawSVG: opts.to || '100%',
                        duration: opts.duration ?? 0.85,
                        stagger: opts.stagger ?? 0.12,
                        ease: opts.ease || 'power2.inOut',
                        immediateRender: true,
                    },
                    at
                );
            }
            if (opts.sfx) {
                recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.21);
            }
            return tl;
        },

        morph2D(tl, target, toShape, at = 0, opts = {}) {
            if (!tl || !target || !toShape || !window.MorphSVGPlugin) return tl;
            tl.to(
                target,
                {
                    morphSVG: toShape,
                    duration: opts.duration ?? 0.9,
                    ease: opts.ease || 'power2.inOut',
                },
                at
            );
            if (opts.sfx) {
                recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.22);
            }
            return tl;
        },

        flowAlongPath2D(tl, targets, pathSelector, at = 0, opts = {}) {
            if (!tl || !targets || !pathSelector || !window.MotionPathPlugin) return tl;
            tl.fromTo(
                targets,
                { opacity: opts.fadeIn === false ? 1 : 0 },
                {
                    opacity: 1,
                    duration: opts.duration ?? 1.6,
                    stagger: opts.stagger ?? 0.18,
                    ease: opts.ease || 'power1.inOut',
                    motionPath: {
                        path: pathSelector,
                        align: pathSelector,
                        alignOrigin: [0.5, 0.5],
                        autoRotate: opts.autoRotate ?? true,
                        start: opts.start ?? 0,
                        end: opts.end ?? 1,
                    },
                    immediateRender: true,
                },
                at
            );
            if (opts.sfx) {
                recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.21);
            }
            return tl;
        },

        counter2D(tl, textTarget, fromValOrOpts, toVal, at = 0, opts = {}) {
            const el = typeof textTarget === 'string' ? document.querySelector(textTarget) : textTarget;
            if (!tl || !el) return tl;
            let startNum = fromValOrOpts;
            let endNum = toVal;
            let tAt = at;
            let optsObj = opts || {};
            if (fromValOrOpts && typeof fromValOrOpts === 'object') {
                optsObj = fromValOrOpts;
                startNum = optsObj.from ?? 0;
                endNum = optsObj.to ?? 100;
                tAt = typeof toVal === 'number' ? toVal : (optsObj.at ?? 0);
            }
            const proxy = { val: Number(startNum || 0) };
            const prefix = optsObj.prefix || '';
            const suffix = optsObj.suffix || '';
            const decimals = optsObj.decimals || 0;
            const renderVal = () => {
                el.textContent = prefix + proxy.val.toFixed(decimals) + suffix;
            };
            renderVal();
            tl.fromTo(
                proxy,
                { val: Number(startNum || 0) },
                {
                    val: Number(endNum || 0),
                    duration: optsObj.duration ?? 1.2,
                    ease: optsObj.ease || 'power2.inOut',
                    immediateRender: false,
                    onUpdate: renderVal,
                },
                tAt
            );
            const sfxName = optsObj.sfx !== undefined ? optsObj.sfx : 'counter_tick';
            if (sfxName) recordSfxEvent(tl, tAt, sfxName, optsObj.gain || 0.22);
            return tl;
        },
    };

    /* --- Kantor2D Expressive Cartoon Storytelling Kit (Polymorphic: supports (parent, opts), (opts), or positional args) --- */
    function isDomParent(node) {
        return Boolean(node && typeof node === 'object' && typeof node.appendChild === 'function');
    }

    const Kantor2D = {
        svgEl(tag, attrs = {}, parent = null) {
            const el = document.createElementNS(SVG_NS, tag);
            if (attrs && typeof attrs === 'object') {
                Object.keys(attrs).forEach((k) => {
                    if (attrs[k] !== undefined && attrs[k] !== null) {
                        el.setAttribute(k, String(attrs[k]));
                    }
                });
            }
            if (isDomParent(parent)) parent.appendChild(el);
            return el;
        },

        createCartoonFace(parentOrOpts = {}, maybeOpts = {}) {
            const parent = isDomParent(parentOrOpts) ? parentOrOpts : null;
            const opts = parent ? (maybeOpts || {}) : (parentOrOpts || {});
            const s = opts.r ? (Number(opts.r) / 30) : (Number(opts.size || 60) / 60);
            const stroke = opts.stroke && opts.stroke !== 'none' ? opts.stroke : '#29221d';
            const g = Kantor2D.svgEl('g', { transform: `translate(${Number(opts.x || 0)} ${Number(opts.y || 0)}) scale(${s.toFixed(3)})` }, parent);

            const resolvedFill = opts.fill === 'none' || opts.noHead === true
                ? null
                : (opts.fill || opts.headFill || (opts.headbandColor ? '#fcd5b5' : null));
            if (resolvedFill) {
                Kantor2D.svgEl('circle', {
                    cx: 0,
                    cy: 0,
                    r: 30,
                    fill: resolvedFill,
                    stroke,
                    'stroke-width': '3.5',
                }, g);
            }

            if (opts.headbandColor) {
                const band = Kantor2D.svgEl('path', {
                    d: 'M -34 -18 Q 0 -28 34 -18 L 32 -8 Q 0 -18 -32 -8 Z',
                    fill: opts.headbandColor,
                    stroke,
                    'stroke-width': '3',
                    'stroke-linejoin': 'round',
                });
                const knot = Kantor2D.svgEl('path', {
                    d: 'M 30 -14 L 46 -22 L 42 -10 L 48 -3 L 31 -9 Z',
                    fill: opts.headbandColor,
                    stroke,
                    'stroke-width': '2.6',
                    'stroke-linejoin': 'round',
                });
                g.appendChild(band);
                g.appendChild(knot);
            }

            const makeExprGroup = (name, buildFn) => {
                const eg = Kantor2D.svgEl('g', { 'data-expr': name, opacity: (opts.expression || 'happy') === name ? '1' : '0' });
                buildFn(eg);
                g.appendChild(eg);
                return eg;
            };

            makeExprGroup('happy', (eg) => {
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -17 -4 Q -12 -11 -7 -4', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M 7 -4 Q 12 -11 17 -4', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -9 9 Q 0 18 9 9', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
            });

            makeExprGroup('sad', (eg) => {
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -12, cy: -2, r: 3.4, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 12, cy: -2, r: 3.4, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -18 -11 L -7 -8 M 18 -11 L 7 -8', stroke, 'stroke-width': '3', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -8 13 Q 0 6 8 13', fill: 'none', stroke, 'stroke-width': '3.2', 'stroke-linecap': 'round' }));
            });

            makeExprGroup('struggle', (eg) => {
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -18 -8 L -8 -3 L -18 2 M 18 -8 L 8 -3 L 18 2', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -11 12 L -5 9 L 0 13 L 5 9 L 11 12', fill: 'none', stroke, 'stroke-width': '3.2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
            });

            makeExprGroup('determined', (eg) => {
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -11, cy: -2, r: 3.6, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 11, cy: -2, r: 3.6, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -18 -12 L -6 -6 M 18 -12 L 6 -6', stroke, 'stroke-width': '3.6', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -8 11 Q 0 8 8 11', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
            });

            makeExprGroup('shocked', (eg) => {
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -12, cy: -3, r: 5.5, fill: '#ffffff', stroke, 'stroke-width': '2.8' }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 12, cy: -3, r: 5.5, fill: '#ffffff', stroke, 'stroke-width': '2.8' }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -12, cy: -3, r: 2.3, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 12, cy: -3, r: 2.3, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('ellipse', { cx: 0, cy: 12, rx: 5.5, ry: 7, fill: stroke }));
            });

            const sweat = Kantor2D.svgEl('path', {
                d: 'M 24 -12 C 28 -4, 31 2, 24 6 C 17 2, 20 -4, 24 -12 Z',
                fill: '#7dd3fc',
                stroke,
                'stroke-width': '2.2',
                opacity: opts.sweat ? '1' : '0',
            });
            g.appendChild(sweat);

            return {
                el: g,
                sweatEl: sweat,
                setExpression(tl, exprName, at = 0, showSweat = null) {
                    if (!tl) return;
                    const groups = Array.from(g.querySelectorAll('[data-expr]'));
                    groups.forEach((eg) => {
                        const isTarget = eg.getAttribute('data-expr') === exprName;
                        tl.to(eg, { opacity: isTarget ? 1 : 0, duration: 0.12 }, at);
                    });
                    if (showSweat !== null) {
                        tl.to(sweat, { opacity: showSweat ? 1 : 0, duration: 0.15 }, at);
                    }
                },
            };
        },

        createThoughtBubble(arg1, arg2 = {}, arg3 = {}) {
            let parent = null;
            let x = 0;
            let y = 0;
            let opts = {};
            if (isDomParent(arg1)) {
                parent = arg1;
                if (typeof arg2 === 'number') {
                    x = arg2;
                    y = typeof arg3 === 'number' ? arg3 : 0;
                } else {
                    opts = arg2 || {};
                    x = Number(opts.x || 0);
                    y = Number(opts.y || 0);
                }
            } else if (arg1 && typeof arg1 === 'object') {
                opts = arg1;
                x = Number(opts.x || 0);
                y = Number(opts.y || 0);
            } else {
                x = Number(arg1 || 0);
                y = Number(arg2 || 0);
                opts = arg3 || {};
            }
            const stroke = opts.stroke || '#29221d';
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})` }, parent);
            g.appendChild(Kantor2D.svgEl('circle', { cx: -75, cy: 115, r: 9, fill: '#ffffff', stroke, 'stroke-width': '3.5' }));
            g.appendChild(Kantor2D.svgEl('circle', { cx: -52, cy: 84, r: 15, fill: '#ffffff', stroke, 'stroke-width': '3.5' }));
            g.appendChild(Kantor2D.svgEl('path', {
                d: 'M -95 25 C -125 25, -135 -25, -100 -42 C -98 -82, -45 -98, -10 -78 C 22 -102, 78 -90, 88 -52 C 128 -45, 132 12, 96 28 C 98 62, 48 75, 14 58 C -18 78, -76 68, -95 25 Z',
                fill: '#ffffff',
                stroke,
                'stroke-width': '4',
                'stroke-linejoin': 'round',
            }));
            const content = Kantor2D.svgEl('g', { class: 'bubble-content' });
            g.appendChild(content);
            const renderBubbleText = (rawText) => {
                while (content.firstChild) content.removeChild(content.firstChild);
                const clean = String(rawText || '').trim();
                if (!clean) return;
                const words = clean.split(/\s+/);
                let lines = [clean];
                if (clean.length > 12 && words.length >= 2) {
                    const mid = Math.ceil(words.length / 2);
                    lines = [words.slice(0, mid).join(' '), words.slice(mid).join(' ')];
                }
                const maxChars = Math.max(...lines.map((l) => l.length));
                const fs = Math.max(16, Math.min(26, Math.floor(176 / Math.max(6, maxChars * 0.62))));
                const startY = lines.length === 1 ? 6 : -(fs * 0.35);
                lines.forEach((ln, idx) => {
                    const tEl = Kantor2D.svgEl('text', {
                        x: 0,
                        y: (startY + idx * (fs * 1.18)).toFixed(1),
                        'text-anchor': 'middle',
                        fill: '#111827',
                        'font-size': String(fs),
                        'font-weight': '900',
                        'font-family': 'system-ui, sans-serif',
                    }, content);
                    tEl.textContent = ln;
                });
            };
            if (opts.text) {
                renderBubbleText(opts.text);
            }
            return { el: g, content, setText: renderBubbleText };
        },

        createCalendarHud(arg1 = 852, arg2 = 152, label = 'HARI', startVal = 1) {
            let parent = null;
            let x = 852;
            let y = 152;
            let lbl = label;
            let sVal = startVal;
            if (isDomParent(arg1)) {
                parent = arg1;
                const o = (arg2 && typeof arg2 === 'object') ? arg2 : {};
                x = Number(o.x ?? 852);
                y = Number(o.y ?? 152);
                lbl = String(o.title || o.label || 'HARI');
                sVal = o.value ?? o.day ?? o.startVal ?? 1;
            } else if (arg1 && typeof arg1 === 'object') {
                x = Number(arg1.x ?? 852);
                y = Number(arg1.y ?? 152);
                lbl = String(arg1.title || arg1.label || 'HARI');
                sVal = arg1.value ?? arg1.day ?? arg1.startVal ?? 1;
            } else {
                x = Number(arg1 ?? 852);
                y = Number(arg2 ?? 152);
            }
            const stroke = '#1f2937';
            const cardW = 176;
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})` }, parent);
            g.appendChild(Kantor2D.svgEl('rect', { x: 0, y: 0, width: cardW, height: 186, rx: 22, fill: '#ffffff', stroke, 'stroke-width': '4.5' }));
            g.appendChild(Kantor2D.svgEl('path', { d: `M 0 22 A 22 22 0 0 1 22 0 L ${cardW - 22} 0 A 22 22 0 0 1 ${cardW} 22 L ${cardW} 58 L 0 58 Z`, fill: '#dc2626', stroke, 'stroke-width': '4.5' }));
            const titleEl = Kantor2D.svgEl('text', { x: cardW / 2, y: 40, 'text-anchor': 'middle', fill: '#ffffff', 'font-size': '26', 'font-weight': '900', 'font-family': 'system-ui, sans-serif' });
            const numEl = Kantor2D.svgEl('text', { x: cardW / 2, y: 142, 'text-anchor': 'middle', fill: '#111827', 'font-size': '64', 'font-weight': '900', 'font-family': 'system-ui, sans-serif' });

            const fitTitle = () => {
                const txt = String(titleEl.textContent || '').trim();
                const fs = txt.length <= 6 ? 26 : Math.max(16, Math.floor(144 / (txt.length * 0.64)));
                titleEl.setAttribute('font-size', String(fs));
                titleEl.setAttribute('y', String(Math.round(31 + fs * 0.34)));
            };
            const fitValue = () => {
                const txt = String(numEl.textContent || '').trim();
                let fs = 64;
                if (txt.length === 3) fs = 52;
                else if (txt.length === 4) fs = 42;
                else if (txt.length === 5) fs = 35;
                else if (txt.length >= 6) fs = Math.max(20, Math.floor(142 / (txt.length * 0.64)));
                numEl.setAttribute('font-size', String(fs));
                numEl.setAttribute('y', String(Math.round(122 + fs * 0.36)));
            };

            titleEl.textContent = lbl;
            numEl.textContent = String(sVal);
            fitTitle();
            fitValue();

            if (typeof MutationObserver !== 'undefined') {
                const obs = new MutationObserver(() => {
                    fitTitle();
                    fitValue();
                });
                obs.observe(titleEl, { characterData: true, childList: true, subtree: true });
                obs.observe(numEl, { characterData: true, childList: true, subtree: true });
            }

            g.appendChild(titleEl);
            g.appendChild(numEl);
            return {
                el: g,
                titleEl,
                numEl,
                dayText: numEl,
                setLabel(nextLbl) {
                    titleEl.textContent = String(nextLbl ?? '');
                    fitTitle();
                },
                setValue(nextVal) {
                    numEl.textContent = String(nextVal ?? '');
                    fitValue();
                },
            };
        },

        createDepthRuler(arg1 = 920, arg2 = 420, height = 980) {
            let parent = null;
            let x = 920;
            let y = 420;
            let h = height;
            if (isDomParent(arg1)) {
                parent = arg1;
                const o = (arg2 && typeof arg2 === 'object') ? arg2 : {};
                x = Number(o.x ?? 48);
                y = Number(o.y ?? o.yStart ?? 420);
                h = Number(o.height ?? (o.yEnd !== undefined && o.yStart !== undefined ? Math.abs(Number(o.yEnd) - Number(o.yStart)) : 920));
            } else if (arg1 && typeof arg1 === 'object') {
                x = Number(arg1.x ?? 48);
                y = Number(arg1.y ?? arg1.yStart ?? 420);
                h = Number(arg1.height ?? (arg1.yEnd !== undefined && arg1.yStart !== undefined ? Math.abs(Number(arg1.yEnd) - Number(arg1.yStart)) : 920));
            } else {
                x = Number(arg1 ?? 920);
                y = Number(arg2 ?? 420);
                h = Number(height ?? 980);
            }
            const stroke = '#29221d';
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})` }, parent);
            g.appendChild(Kantor2D.svgEl('rect', { x: 0, y: 0, width: 62, height: h, rx: 8, fill: '#eab308', stroke, 'stroke-width': '3.8' }));
            const ticks = Math.floor(h / 36);
            for (let i = 1; i < ticks; i += 1) {
                const ty = i * 36;
                const w = i % 3 === 0 ? 32 : 18;
                g.appendChild(Kantor2D.svgEl('line', { x1: 0, y1: ty, x2: w, y2: ty, stroke, 'stroke-width': '3.2', 'stroke-linecap': 'round' }));
            }
            return { el: g };
        },

        createEnergySpark(arg1 = 24, arg2 = '#ffffff') {
            let parent = null;
            let x = 0;
            let y = 0;
            let size = 24;
            let fill = '#ffffff';
            if (isDomParent(arg1)) {
                parent = arg1;
                const o = (arg2 && typeof arg2 === 'object') ? arg2 : {};
                x = Number(o.x || 0);
                y = Number(o.y || 0);
                size = Number(o.size || 24);
                fill = String(o.color || o.fill || '#ffffff');
            } else if (arg1 && typeof arg1 === 'object') {
                x = Number(arg1.x || 0);
                y = Number(arg1.y || 0);
                size = Number(arg1.size || 24);
                fill = String(arg1.color || arg1.fill || '#ffffff');
            } else {
                size = Number(arg1 || 24);
                fill = String(arg2 || '#ffffff');
            }
            const r = size;
            const ir = size * 0.28;
            const attrs = {
                d: `M 0 ${-r} Q ${ir} ${-ir} ${r} 0 Q ${ir} ${ir} 0 ${r} Q ${-ir} ${ir} ${-r} 0 Q ${-ir} ${-ir} 0 ${-r} Z`,
                fill,
                stroke: '#29221d',
                'stroke-width': '2',
            };
            if (x !== 0 || y !== 0) {
                attrs.transform = `translate(${x} ${y})`;
            }
            return Kantor2D.svgEl('path', attrs, parent);
        },

        createParticles(parent, tl, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const preset = String(opts.preset || 'dust').toLowerCase();
            const count = Math.max(8, Math.min(90, Number(opts.count ?? (preset === 'rain' ? 48 : 26))));
            const xMin = Number(opts.xMin ?? 0);
            const xMax = Number(opts.xMax ?? 1080);
            const yMin = Number(opts.yMin ?? 0);
            const yMax = Number(opts.yMax ?? 1920);
            const at = Number(opts.at ?? 0);
            const dur = Number(opts.duration ?? 8.0);
            const spanX = Math.max(40, xMax - xMin);
            const spanY = Math.max(40, yMax - yMin);

            const palettes = {
                dust: ['#fde68a', '#ffffff', '#e2e8f0'],
                rain: ['#93c5fd', '#bae6fd', '#e0f2fe'],
                snow: ['#ffffff', '#e0f2fe', '#f1f5f9'],
                sparks: ['#fde047', '#fb923c', '#ffffff'],
                embers: ['#f97316', '#ef4444', '#fde047'],
                leaves: ['#4ade80', '#22c55e', '#84cc16', '#eab308'],
                confetti: ['#ef4444', '#facc15', '#38bdf8', '#4ade80', '#c084fc'],
                bubbles: ['#67e8f9', '#a5f3fc', '#ffffff'],
                smoke: ['#cbd5e1', '#94a3b8', '#e2e8f0'],
                blood_cells: ['#ef4444', '#dc2626', '#f87171'],
                debris: ['#78716c', '#57534e', '#a8a29e'],
            };
            const colors = Array.isArray(opts.colors) && opts.colors.length > 0 ? opts.colors : (palettes[preset] || palettes.dust);
            const g = Kantor2D.svgEl('g', { class: `km-particles-${preset}`, 'pointer-events': 'none' }, parent);

            let seed = Math.abs(Math.floor(count * 97 + at * 131 + xMin + yMin)) + 31;
            const rand = () => {
                seed = (seed * 1664525 + 1013904223) % 4294967296;
                return seed / 4294967296;
            };

            const items = [];
            for (let i = 0; i < count; i += 1) {
                const col = colors[i % colors.length];
                const bx = xMin + rand() * spanX;
                const by = yMin + rand() * spanY;
                const sz = Number(opts.size ?? (preset === 'smoke' ? 20 : (preset === 'rain' ? 28 : 7))) * (0.55 + rand() * 0.9);
                const spd = 0.65 + rand() * 0.85;
                const ph = rand() * Math.PI * 2;
                let node;
                if (preset === 'rain') {
                    node = Kantor2D.svgEl('line', {
                        x1: 0, y1: 0, x2: -sz * 0.25, y2: sz,
                        stroke: col, 'stroke-width': '2.4', 'stroke-linecap': 'round', opacity: (0.45 + rand() * 0.4).toFixed(2),
                    }, g);
                } else if (preset === 'leaves') {
                    node = Kantor2D.svgEl('path', {
                        d: `M 0 ${-sz} Q ${sz * 0.8} 0 0 ${sz} Q ${-sz * 0.8} 0 0 ${-sz} Z`,
                        fill: col, stroke: '#1f2937', 'stroke-width': '1.4', opacity: '0.88',
                    }, g);
                } else if (preset === 'confetti' || preset === 'debris') {
                    node = Kantor2D.svgEl('rect', {
                        x: (-sz * 0.5).toFixed(1), y: (-sz * 0.35).toFixed(1),
                        width: sz.toFixed(1), height: (sz * 0.7).toFixed(1),
                        rx: preset === 'debris' ? '2' : '1', fill: col, opacity: '0.9',
                    }, g);
                } else if (preset === 'bubbles') {
                    node = Kantor2D.svgEl('circle', {
                        cx: 0, cy: 0, r: sz.toFixed(1),
                        fill: 'none', stroke: col, 'stroke-width': '2.2', opacity: '0.72',
                    }, g);
                } else if (preset === 'blood_cells') {
                    node = Kantor2D.svgEl('ellipse', {
                        cx: 0, cy: 0, rx: sz.toFixed(1), ry: (sz * 0.68).toFixed(1),
                        fill: col, stroke: '#7f1d1d', 'stroke-width': '1.6', opacity: '0.9',
                    }, g);
                } else {
                    node = Kantor2D.svgEl('circle', {
                        cx: 0, cy: 0, r: sz.toFixed(1),
                        fill: col, opacity: (preset === 'smoke' ? 0.26 : (0.42 + rand() * 0.45)).toFixed(2),
                    }, g);
                }
                items.push({ node, bx, by, spd, ph, rotSpd: (rand() - 0.5) * 180 });
            }

            const proxy = { t: 0 };
            const update = () => {
                const t = proxy.t;
                for (let i = 0; i < items.length; i += 1) {
                    const it = items[i];
                    let x = it.bx;
                    let y = it.by;
                    let rot = 0;
                    if (preset === 'rain') {
                        y = yMin + (((it.by - yMin + t * 980 * it.spd) % spanY) + spanY) % spanY;
                        x = xMin + (((it.bx - xMin - t * 210 * it.spd) % spanX) + spanX) % spanX;
                    } else if (preset === 'snow' || preset === 'leaves' || preset === 'confetti' || preset === 'debris') {
                        const fallSpeed = preset === 'debris' ? 420 : (preset === 'confetti' ? 280 : 145);
                        y = yMin + (((it.by - yMin + t * fallSpeed * it.spd) % spanY) + spanY) % spanY;
                        x = it.bx + Math.sin(t * 2.1 * it.spd + it.ph) * 44;
                        rot = t * it.rotSpd;
                    } else if (preset === 'embers' || preset === 'bubbles' || preset === 'smoke' || preset === 'sparks') {
                        const riseSpeed = preset === 'sparks' ? 320 : 165;
                        y = yMin + (((it.by - yMin - t * riseSpeed * it.spd) % spanY) + spanY) % spanY;
                        x = it.bx + Math.sin(t * 2.4 * it.spd + it.ph) * 32;
                    } else if (preset === 'blood_cells') {
                        x = xMin + (((it.bx - xMin + t * 240 * it.spd) % spanX) + spanX) % spanX;
                        y = it.by + Math.sin(t * 3.1 + it.ph) * 18;
                        rot = Math.sin(t * 2.5 + it.ph) * 28;
                    } else {
                        x = it.bx + Math.cos(t * 0.75 * it.spd + it.ph) * 26;
                        y = it.by + Math.sin(t * 0.9 * it.spd + it.ph) * 24;
                    }
                    it.node.setAttribute('transform', `translate(${x.toFixed(1)} ${y.toFixed(1)}) rotate(${rot.toFixed(1)})`);
                }
            };
            update();
            tl.fromTo(proxy, { t: 0 }, { t: dur, duration: dur, ease: 'none', immediateRender: false, onUpdate: update }, at);
            return g;
        },

        createShockwave(parent, tl, at = 0, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 960);
            const maxR = Number(opts.maxRadius ?? 190);
            const dur = Number(opts.duration ?? 0.55);
            const color = String(opts.color || '#ffffff');
            const ring = Kantor2D.svgEl('circle', {
                cx: x, cy: y, r: 8,
                fill: 'none', stroke: color, 'stroke-width': String(opts.strokeWidth ?? 10),
                opacity: '0', 'pointer-events': 'none',
            }, parent);
            const proxy = { p: 0 };
            const update = () => {
                const p = proxy.p;
                const vis = p > 0.002 && p < 0.995;
                ring.setAttribute('r', (8 + p * maxR).toFixed(1));
                ring.setAttribute('stroke-width', Math.max(1.2, Number(opts.strokeWidth ?? 10) * (1 - p * 0.82)).toFixed(1));
                ring.setAttribute('opacity', vis ? ((1 - p) * 0.88).toFixed(3) : '0');
            };
            update();
            tl.fromTo(proxy, { p: 0 }, { p: 1, duration: dur, ease: 'power2.out', immediateRender: false, onUpdate: update }, at);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.23);
            return ring;
        },

        createSpeedLines(parent, tl, at = 0, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const cx = Number(opts.cx ?? 540);
            const cy = Number(opts.cy ?? 960);
            const count = Math.max(8, Math.min(36, Number(opts.count ?? 18)));
            const innerR = Number(opts.innerRadius ?? 280);
            const outerR = Number(opts.outerRadius ?? 1120);
            const dur = Number(opts.duration ?? 0.5);
            const color = String(opts.color || '#ffffff');
            const g = Kantor2D.svgEl('g', { opacity: '0', 'pointer-events': 'none' }, parent);
            for (let i = 0; i < count; i += 1) {
                const ang = (i / count) * Math.PI * 2 + (i % 2) * 0.06;
                const r0 = innerR + (i % 3) * 45;
                const x1 = cx + Math.cos(ang) * r0;
                const y1 = cy + Math.sin(ang) * r0;
                const x2 = cx + Math.cos(ang) * outerR;
                const y2 = cy + Math.sin(ang) * outerR;
                Kantor2D.svgEl('line', {
                    x1: x1.toFixed(1), y1: y1.toFixed(1), x2: x2.toFixed(1), y2: y2.toFixed(1),
                    stroke: color, 'stroke-width': String(2.5 + (i % 3) * 1.5), 'stroke-linecap': 'round', opacity: '0.68',
                }, g);
            }
            tl.fromTo(g, { opacity: 0 }, { opacity: 0.85, duration: dur * 0.28, ease: 'power2.out', immediateRender: false }, at);
            tl.to(g, { opacity: 0, duration: dur * 0.72, ease: 'power2.in' }, at + dur * 0.28);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.21);
            return g;
        },

        createLightRays(parent, tl, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const cx = Number(opts.cx ?? 540);
            const cy = Number(opts.cy ?? 180);
            const count = Math.max(4, Math.min(14, Number(opts.count ?? 7)));
            const radius = Number(opts.radius ?? 1450);
            const color = String(opts.color || '#fef08a');
            const at = Number(opts.at ?? 0);
            const dur = Number(opts.duration ?? 8.0);
            const g = Kantor2D.svgEl('g', {
                transform: `translate(${cx} ${cy})`,
                opacity: String(opts.opacity ?? 0.22),
                'pointer-events': 'none',
            }, parent);
            for (let i = 0; i < count; i += 1) {
                const a1 = (i / count) * Math.PI * 2;
                const a2 = a1 + (Math.PI / count) * 0.52;
                const x1 = Math.cos(a1) * radius;
                const y1 = Math.sin(a1) * radius;
                const x2 = Math.cos(a2) * radius;
                const y2 = Math.sin(a2) * radius;
                Kantor2D.svgEl('polygon', { points: `0,0 ${x1.toFixed(1)},${y1.toFixed(1)} ${x2.toFixed(1)},${y2.toFixed(1)}`, fill: color }, g);
            }
            const proxy = { rot: 0 };
            tl.fromTo(
                proxy,
                { rot: 0 },
                {
                    rot: Number(opts.rotateDeg ?? 28),
                    duration: dur,
                    ease: 'none',
                    immediateRender: false,
                    onUpdate: () => g.setAttribute('transform', `translate(${cx} ${cy}) rotate(${proxy.rot.toFixed(2)})`),
                },
                at
            );
            return g;
        },

        // --- 2D PETA EDITORIAL ATLAS KIT (Vox / Johnny Harris 2.5D Clarity) ---
        createAtlasBackdrop(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const w = Number(opts.width ?? 1080);
            const h = Number(opts.height ?? 1920);
            const gridStep = Math.max(60, Number(opts.gridStep ?? 120));
            const oceanTop = String(opts.oceanTop || '#C4D9E4');
            const oceanMid = String(opts.oceanMid || '#A7C3D4');
            const oceanBot = String(opts.oceanBottom || '#8BAEC3');
            const uid = 'ka-atlas-' + Math.floor(Math.random() * 1e6);
            const g = Kantor2D.svgEl('g', { class: 'ka-atlas-backdrop', 'pointer-events': 'none' }, parent);

            const ownerSvg = parent.ownerSVGElement || (parent.tagName && parent.tagName.toLowerCase() === 'svg' ? parent : null);
            if (ownerSvg) {
                let defs = ownerSvg.querySelector('defs');
                if (!defs) {
                    defs = Kantor2D.svgEl('defs', {}, ownerSvg);
                }
                const lg = Kantor2D.svgEl('linearGradient', { id: uid + '-ocean', x1: '0%', y1: '0%', x2: '0%', y2: '100%' }, defs);
                Kantor2D.svgEl('stop', { offset: '0%', 'stop-color': oceanTop }, lg);
                Kantor2D.svgEl('stop', { offset: '55%', 'stop-color': oceanMid }, lg);
                Kantor2D.svgEl('stop', { offset: '100%', 'stop-color': oceanBot }, lg);

                const rg = Kantor2D.svgEl('radialGradient', { id: uid + '-vig', cx: '50%', cy: '48%', r: '68%' }, defs);
                Kantor2D.svgEl('stop', { offset: '62%', 'stop-color': '#0F172A', 'stop-opacity': '0' }, rg);
                Kantor2D.svgEl('stop', { offset: '100%', 'stop-color': '#0F172A', 'stop-opacity': '0.18' }, rg);

                Kantor2D.svgEl('rect', { x: -160, y: -160, width: w + 320, height: h + 320, fill: `url(#${uid}-ocean)` }, g);
            } else {
                Kantor2D.svgEl('rect', { x: -160, y: -160, width: w + 320, height: h + 320, fill: oceanMid }, g);
            }

            // Latitude / Longitude graticule lines
            const gridG = Kantor2D.svgEl('g', { stroke: '#334E68', 'stroke-opacity': '0.14', 'stroke-width': '1.5' }, g);
            for (let x = 0; x <= w; x += gridStep) {
                Kantor2D.svgEl('line', { x1: x, y1: -120, x2: x, y2: h + 120 }, gridG);
            }
            for (let y = 0; y <= h; y += gridStep) {
                Kantor2D.svgEl('line', { x1: -120, y1: y, x2: w + 120, y2: y }, gridG);
            }

            if (opts.showCoords !== false) {
                const coordG = Kantor2D.svgEl('g', {
                    fill: '#1E3A5F',
                    'fill-opacity': '0.42',
                    'font-family': "'Plus Jakarta Sans', 'Inter', sans-serif",
                    'font-size': '15',
                    'font-weight': '600',
                    'letter-spacing': '0.06em',
                }, g);
                const lats = Array.isArray(opts.latLabels) ? opts.latLabels : ['5°LU', '0°', '5°LS', '10°LS'];
                lats.forEach((lbl, idx) => {
                    const ty = 340 + idx * 360;
                    if (ty < h - 220) {
                        const t = Kantor2D.svgEl('text', { x: 26, y: ty }, coordG);
                        t.textContent = lbl;
                    }
                });
            }

            // Editorial double map frame + subtle degree border ticks + vignette
            if (ownerSvg) {
                Kantor2D.svgEl('rect', { x: -160, y: -160, width: w + 320, height: h + 320, fill: `url(#${uid}-vig)` }, g);
            }
            Kantor2D.svgEl('rect', { x: 18, y: 18, width: w - 36, height: h - 36, fill: 'none', stroke: '#1E293B', 'stroke-opacity': '0.28', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('rect', { x: 25, y: 25, width: w - 50, height: h - 50, fill: 'none', stroke: '#1E293B', 'stroke-opacity': '0.14', 'stroke-width': '1' }, g);
            const tickG = Kantor2D.svgEl('g', { stroke: '#1E293B', 'stroke-opacity': '0.26', 'stroke-width': '1.2' }, g);
            for (let tx = 60; tx < w - 40; tx += 60) {
                Kantor2D.svgEl('line', { x1: tx, y1: 18, x2: tx, y2: 25 }, tickG);
                Kantor2D.svgEl('line', { x1: tx, y1: h - 25, x2: tx, y2: h - 18 }, tickG);
            }
            for (let ty = 60; ty < h - 40; ty += 60) {
                Kantor2D.svgEl('line', { x1: 18, y1: ty, x2: 25, y2: ty }, tickG);
                Kantor2D.svgEl('line', { x1: w - 25, y1: ty, x2: w - 18, y2: ty }, tickG);
            }
            return g;
        },

        createMapPin(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 960);
            const label = String(opts.label || '').trim();
            const sublabel = String(opts.sublabel || '').trim();
            const accent = String(opts.color || '#DC2626');
            const theme = String(opts.theme || 'dark'); // 'dark' | 'light'
            const side = String(opts.side || 'top'); // 'top' | 'right' | 'left' | 'bottom'
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})`, class: 'ka-map-pin' }, parent);

            // Radar pulse halo + crisp dot
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: 22, fill: accent, opacity: '0.22' }, g);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: 11, fill: accent, stroke: '#FFFFFF', 'stroke-width': '4' }, g);

            if (label !== '') {
                const fontSize = Number(opts.fontSize ?? 24);
                const subSize = Math.max(15, Math.round(fontSize * 0.68));
                const maxLen = Math.max(label.length, Math.ceil(sublabel.length * 0.72));
                const boxW = Math.max(130, Math.round(maxLen * fontSize * 0.62) + 42);
                const boxH = sublabel !== '' ? Math.round(fontSize * 2.55) : Math.round(fontSize * 1.85);
                let bx = -boxW / 2;
                let by = -boxH - 28;
                let lx = 0;
                let ly = -28;
                if (side === 'right') { bx = 28; by = -boxH / 2; lx = 28; ly = 0; }
                else if (side === 'left') { bx = -boxW - 28; by = -boxH / 2; lx = -28; ly = 0; }
                else if (side === 'bottom') { bx = -boxW / 2; by = 28; lx = 0; ly = 28; }

                Kantor2D.svgEl('line', { x1: 0, y1: 0, x2: lx, y2: ly, stroke: theme === 'dark' ? '#0F172A' : '#334155', 'stroke-width': '3' }, g);
                Kantor2D.svgEl('rect', {
                    x: bx, y: by, width: boxW, height: boxH, rx: 12,
                    fill: theme === 'dark' ? '#0F172A' : '#FFFDF7',
                    stroke: accent, 'stroke-width': '3',
                }, g);
                const t1 = Kantor2D.svgEl('text', {
                    x: bx + boxW / 2,
                    y: by + (sublabel !== '' ? fontSize + 12 : boxH / 2 + fontSize * 0.34),
                    'text-anchor': 'middle',
                    fill: theme === 'dark' ? '#F8FAFC' : '#0F172A',
                    'font-family': "'Plus Jakarta Sans', 'Inter', sans-serif",
                    'font-size': String(fontSize),
                    'font-weight': '800',
                    'letter-spacing': '0.02em',
                }, g);
                t1.textContent = label;
                if (sublabel !== '') {
                    const t2 = Kantor2D.svgEl('text', {
                        x: bx + boxW / 2,
                        y: by + fontSize + subSize + 20,
                        'text-anchor': 'middle',
                        fill: theme === 'dark' ? '#CBD5E1' : '#475569',
                        'font-family': "'Plus Jakarta Sans', 'Inter', sans-serif",
                        'font-size': String(subSize),
                        'font-weight': '600',
                    }, g);
                    t2.textContent = sublabel;
                }
            }
            return g;
        },

        createAnimatedRoute(parent, tl, opts = {}) {
            if (!isDomParent(parent)) return null;
            const d = String(opts.d || '');
            if (!d) return null;
            const color = String(opts.color || '#DC2626');
            const width = Number(opts.width ?? 7.5);
            const at = Number(opts.at ?? 0.3);
            const dur = Number(opts.duration ?? 2.0);
            const g = Kantor2D.svgEl('g', { class: 'ka-map-route' }, parent);

            const halo = Kantor2D.svgEl('path', {
                d, fill: 'none', stroke: '#FFFFFF', 'stroke-width': String(width + 5),
                'stroke-linecap': 'round', 'stroke-linejoin': 'round', opacity: '0.88',
            }, g);
            const line = Kantor2D.svgEl('path', {
                d, fill: 'none', stroke: color, 'stroke-width': String(width),
                'stroke-linecap': 'round', 'stroke-linejoin': 'round',
            }, g);
            if (opts.dashed) {
                line.setAttribute('stroke-dasharray', String(opts.dashPattern || '18 12'));
            }
            if (tl) {
                let totalLen = 900;
                try { if (typeof line.getTotalLength === 'function') totalLen = Math.max(40, line.getTotalLength()); } catch (_) {}
                if (!opts.dashed) {
                    halo.setAttribute('stroke-dasharray', String(totalLen));
                    halo.setAttribute('stroke-dashoffset', String(totalLen));
                    line.setAttribute('stroke-dasharray', String(totalLen));
                    line.setAttribute('stroke-dashoffset', String(totalLen));
                    tl.to([halo, line], { strokeDashoffset: 0, duration: dur, ease: opts.ease || 'power2.inOut' }, at);
                } else {
                    tl.fromTo(g, { opacity: 0 }, { opacity: 1, duration: Math.min(0.6, dur), ease: 'power1.out' }, at);
                }
            }
            return g;
        },

        createCompassRose(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 950);
            const y = Number(opts.y ?? 255);
            const r = Number(opts.r ?? 46);
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})`, class: 'ka-compass-rose' }, parent);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r, fill: '#FFFDF7', 'fill-opacity': '0.9', stroke: '#1E293B', 'stroke-width': '3' }, g);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: r * 0.84, fill: 'none', stroke: '#94A3B8', 'stroke-width': '1.5', 'stroke-dasharray': '4 4' }, g);
            Kantor2D.svgEl('polygon', { points: `0,${-r * 0.72} ${r * 0.16},0 0,${r * 0.1} ${-r * 0.16},0`, fill: '#DC2626' }, g);
            Kantor2D.svgEl('polygon', { points: `0,${r * 0.72} ${r * 0.16},0 0,${-r * 0.1} ${-r * 0.16},0`, fill: '#334155' }, g);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: r * 0.1, fill: '#F59E0B', stroke: '#1E293B', 'stroke-width': '2' }, g);
            const u = Kantor2D.svgEl('text', { x: 0, y: -r * 0.76 - 2, 'text-anchor': 'middle', fill: '#DC2626', 'font-size': '14', 'font-weight': '800', 'font-family': 'sans-serif' }, g);
            u.textContent = 'U';
            return g;
        },

        createScaleBar(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 82);
            const y = Number(opts.y ?? 1440);
            const label = String(opts.label || '0     250     500 KM');
            const w = Math.max(Number(opts.width ?? 230), Math.ceil(label.length * 9.5) + 20);
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})`, class: 'ka-scale-bar' }, parent);
            Kantor2D.svgEl('rect', { x: -12, y: -28, width: w + 24, height: 48, rx: 8, fill: '#FFFDF7', 'fill-opacity': '0.9', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('rect', { x: 0, y: 0, width: w / 2, height: 10, fill: '#0F172A' }, g);
            Kantor2D.svgEl('rect', { x: w / 2, y: 0, width: w / 2, height: 10, fill: '#FFFFFF', stroke: '#0F172A', 'stroke-width': '2' }, g);
            const t = Kantor2D.svgEl('text', { x: 0, y: -8, fill: '#0F172A', 'font-size': '14', 'font-weight': '700', 'font-family': "'Plus Jakarta Sans', sans-serif" }, g);
            t.textContent = label;
            return g;
        },

        // Accurate geographic coastlines (normalized Nusantara equirectangular coordinates, 1000x1000 local space)
        // Eliminates oval/baguette/sausage island approximations & renders 5-layer editorial cartography automatically.
        GEO_COASTLINES: {
                  "sumatra": {
                            "d": "M 137,321.7 L 145.7,338 L 143.6,351.4 L 141.1,350.1 L 139.3,342.6 L 135.4,338.7 L 133.5,330.8 L 129.2,323 L 132.5,323.3 L 134.7,319.4 L 137,321.7 Z M 169.6,427.7 L 167.8,427.7 L 163.2,422.2 L 158.7,408.8 L 160.3,401.3 L 165.1,400.6 L 169,416.6 L 171.7,422.8 L 171.7,426.4 L 169.6,427.7 Z M 117.8,199 L 127.1,197.7 L 138.3,199.7 L 145.3,210.5 L 147.1,217.6 L 151.9,225.5 L 151.7,233 L 153.1,236.2 L 159.9,241.5 L 162.2,247 L 180.6,265.9 L 196.1,298.2 L 203.1,306 L 202,296.6 L 206.2,295.9 L 211.1,304.1 L 214.6,314.5 L 220.6,316.8 L 226.6,325.3 L 228.9,336.4 L 232.2,342.3 L 235.7,345.2 L 241.1,346.2 L 244.6,350.7 L 245.4,353.7 L 244.2,356 L 235.3,362.5 L 241.9,360.5 L 250.6,353 L 253.4,354 L 257,360.2 L 259.4,368 L 252.4,375.9 L 252,381.4 L 253.9,385 L 252.6,388.6 L 254.3,394.1 L 258,398.7 L 270.8,404.6 L 273.3,429 L 274.5,432.3 L 279.9,437.8 L 279.5,442.4 L 276.1,448.9 L 276.1,454.1 L 282.3,447 L 290.6,447.3 L 294.1,450.9 L 303.4,472.7 L 299.1,487.4 L 300.9,494.6 L 298.9,505.4 L 300.1,533.1 L 298.8,554.9 L 297.4,559.5 L 294.9,558.9 L 289.6,550.7 L 284.4,557.2 L 275.9,549.7 L 276.6,561.8 L 275.1,562.4 L 260.2,535.4 L 235.1,505 L 227.2,487.1 L 216.5,473.1 L 211.3,458.7 L 207.6,454.1 L 203.1,443 L 202.5,432.9 L 195.4,412.1 L 191.5,395.7 L 183.1,379.8 L 179.5,368 L 169.6,358.2 L 162.6,320.7 L 158.7,308.7 L 147.3,296.6 L 141.3,292.7 L 139.1,276.7 L 135.2,272.4 L 127.1,252.9 L 123.8,248.6 L 116.8,245 L 98.6,214.4 L 93,197.4 L 93.1,189.6 L 96.6,186 L 101.1,186.7 L 110.8,197.1 L 117.8,199 Z M 219,301.8 L 220.2,306.4 L 219.2,311.3 L 215,313.2 L 213,307.7 L 213.2,303.8 L 217.7,300.2 L 219,301.8 Z M 233,337.4 L 232,338.3 L 230.1,334.4 L 229.7,324 L 233.2,329.5 L 233,337.4 Z M 234.2,322 L 234.4,326.3 L 226.2,320.7 L 225,317.1 L 233.8,320.4 L 234.2,322 Z M 244.6,345.2 L 244.2,346.5 L 234.2,341.6 L 234.5,334.1 L 235.3,332.8 L 244.1,341.6 L 244.6,345.2 Z M 247.3,341.3 L 245.8,341.9 L 241.9,337 L 238.2,335.4 L 238.8,331.8 L 244.1,334.7 L 247.3,341.3 Z M 249.5,352 L 246.8,351.7 L 247.7,346.8 L 248.7,346.8 L 249.5,352 Z M 252.8,348.1 L 250.6,344.2 L 251.6,341.3 L 253.8,346.2 L 252.8,348.1 Z M 263.8,331.2 L 266.2,331.5 L 264.6,337.4 L 262.1,334.7 L 263.8,331.2 Z M 274.9,329.9 L 276.3,335.4 L 274.7,342.6 L 273.1,341.9 L 272,335.4 L 268.3,336.7 L 268.3,333.8 L 270.4,331.2 L 274.9,329.9 Z M 278.6,375.5 L 279.7,374.2 L 282.8,378.8 L 281.1,380.1 L 277,376.5 L 274.3,377.8 L 272.2,375.9 L 273.9,369 L 278.6,375.5 Z M 272.6,380.4 L 274.9,385 L 273.3,389.2 L 271.4,388.6 L 270.4,391.2 L 268.5,384.7 L 272.6,380.4 Z M 258.4,381.1 L 253,381.4 L 254.7,377.2 L 258,378.8 L 258.4,381.1 Z M 231.8,548.4 L 230.3,548.4 L 226.8,543.2 L 228.5,542.2 L 231.8,544.8 L 231.8,548.4 Z M 194,473.4 L 194.8,478.3 L 189.9,467.2 L 189.7,460.7 L 194.6,467.5 L 194,473.4 Z M 189.9,459 L 188.4,461.6 L 186.1,461.6 L 185.3,454.8 L 186.1,451.5 L 189.9,459 Z M 182.8,446 L 178.3,443.4 L 176.9,440.1 L 177.5,435.9 L 179.8,436.9 L 182.8,446 Z M 156,386.9 L 154.8,388.6 L 153.1,386.9 L 155.4,377.2 L 153.3,369.7 L 155.2,370.3 L 157.7,378.1 L 156,386.9 Z M 117.2,292.7 L 104.6,283.2 L 102.8,277.3 L 104.6,274.4 L 106.3,275.4 L 116.4,287.8 L 117.2,292.7 Z M 297.6,276.4 L 296.2,269.8 L 299.1,272.4 L 297.6,276.4 Z",
                            "mountains": [
                                      [
                                                119.9,
                                                229.4
                                      ],
                                      [
                                                141.3,
                                                265.3
                                      ],
                                      [
                                                164.5,
                                                310.9
                                      ],
                                      [
                                                182,
                                                356.6
                                      ],
                                      [
                                                199.4,
                                                399
                                      ],
                                      [
                                                216.9,
                                                441.4
                                      ],
                                      [
                                                238.2,
                                                483.8
                                      ],
                                      [
                                                261.5,
                                                523
                                      ]
                            ],
                            "rivers": [
                                      "M 170.3,317.5 Q 209.1,333.8 236.3,346.8",
                                      "M 195.6,386 Q 224.7,382.7 251.8,376.2",
                                      "M 230.5,451.2 Q 259.6,461 280.9,447.9"
                            ],
                            "lake": {
                                      "cx": 163.6,
                                      "cy": 284.8,
                                      "rx": 7,
                                      "ry": 3.5,
                                      "rot": 45
                            }
                  },
                  "malaya": {
                            "d": "M 188.2,159.6 L 190.1,151.4 L 192.7,156 L 200.6,158.9 L 202.7,165.8 L 206.2,166.1 L 206.8,175.2 L 204.9,181.4 L 207.4,185.7 L 210.3,180.8 L 216.1,176.9 L 218.4,181.1 L 220.6,181.1 L 225.8,170.7 L 226.6,166.1 L 230.1,167.4 L 234.9,178.5 L 246,193.2 L 252.2,211.4 L 252.8,217.3 L 253.2,226.4 L 251,246.7 L 252.8,254.8 L 252.6,274.1 L 254.5,279.3 L 259.8,285.5 L 267.7,313.5 L 269.1,321.4 L 268.3,324.3 L 265.6,323.7 L 263.1,316.8 L 263.3,322 L 257.4,322.4 L 253.4,326.3 L 251,319.1 L 238.8,309 L 220.4,285.8 L 215.3,282.2 L 211.1,275.4 L 212,271.5 L 211.1,263.6 L 199.8,240.1 L 201.4,238.5 L 197.9,227.1 L 197.9,218 L 192.7,187.3 L 192.5,174.6 L 188.2,159.6 Z M 267.7,280.6 L 266,279.3 L 266.9,276 L 267.7,280.6 Z M 191.5,196.8 L 189.5,197.4 L 190.5,191.2 L 192.5,193.2 L 191.5,196.8 Z M 183,158.6 L 184.3,162.2 L 180.8,165.4 L 179.1,160.2 L 183,158.6 Z M 211.5,272.1 L 210.5,272.8 L 211.3,269.5 L 211.5,272.1 Z",
                            "mountains": [
                                      [
                                                213,
                                                200
                                      ],
                                      [
                                                216.9,
                                                232.6
                                      ],
                                      [
                                                224.7,
                                                265.3
                                      ]
                            ],
                            "rivers": [
                                      "M 220.8,239.2 Q 238.2,252.2 251.8,255.5"
                            ]
                  },
                  "singapura": {
                            "d": "M 262.9,326.3 L 260,328.2 L 256.7,326.3 L 257.6,323.3 L 260,322.4 L 263.4,325 L 262.9,326.3 Z",
                            "mountains": [],
                            "rivers": []
                  },
                  "bangka_belitung": {
                            "d": "M 303,424.1 L 309.2,449.9 L 318.1,453.5 L 315.4,457.7 L 314.1,464.3 L 315.2,469.8 L 302.2,462 L 300.5,455.8 L 301.1,450.9 L 299.5,448.6 L 298.2,440.8 L 293.5,437.5 L 289.4,438.8 L 285.4,436.2 L 286.5,432.3 L 290,428.7 L 290,423.8 L 291.8,420.9 L 294.1,419.6 L 296.4,426.1 L 297.4,423.8 L 296.8,419.6 L 300.5,418.6 L 302.8,421.5 L 303,424.1 Z M 345.1,467.5 L 344.3,472.1 L 342.2,475 L 338.3,470.4 L 337.5,472.7 L 333.5,474.4 L 334.1,471.4 L 332.5,464.9 L 334.6,453.5 L 337.9,452.2 L 345.3,457.7 L 346.7,462 L 345.1,467.5 Z",
                            "mountains": [],
                            "rivers": []
                  },
                  "jawa": {
                            "d": "M 328.8,565.7 L 330.8,569.3 L 334.6,572.6 L 343.8,575.2 L 346.7,573.9 L 351.1,580.7 L 352.7,589.2 L 356.2,591.8 L 366.3,593.8 L 370.1,591.8 L 378.7,595.4 L 383.7,594.4 L 388.2,596.4 L 391.1,591.8 L 393.4,582.3 L 396.1,579.1 L 399.2,580.4 L 402.7,587.9 L 409.7,586.6 L 413.6,590.5 L 418.4,591.8 L 421.3,595.1 L 429.1,595.7 L 431.2,605.2 L 433.9,607.8 L 433.9,615.9 L 438.2,619.5 L 442.9,621.5 L 447.7,621.5 L 458.8,618.5 L 465.4,623.8 L 465.9,630.6 L 465,644 L 466.1,648.9 L 469.1,654.4 L 468.7,655.7 L 466.3,654.8 L 462.8,650.8 L 456.3,649.2 L 442.9,640.1 L 431.8,644 L 420.8,641.1 L 409.1,640.4 L 391.7,635.5 L 380.6,627 L 365.9,621.2 L 355.4,619.9 L 352.1,621.2 L 349.8,624.1 L 339.5,621.5 L 332.3,615.6 L 327.3,613.3 L 311,610.1 L 310.4,605.8 L 312.3,599.6 L 306.1,595.7 L 299.1,593.1 L 287.9,592.8 L 287.5,590.8 L 289.4,587.2 L 291.8,591.1 L 294.1,587.2 L 295.6,580.7 L 296.6,581.7 L 298.2,580.4 L 299.7,569.3 L 303.6,562.4 L 318.3,568.6 L 321.8,565.7 L 322.6,562.1 L 328.8,565.7 Z",
                            "mountains": [
                                      [
                                                319.7,
                                                591.5
                                      ],
                                      [
                                                337.2,
                                                602.9
                                      ],
                                      [
                                                364.3,
                                                606.1
                                      ],
                                      [
                                                387.6,
                                                612.7
                                      ],
                                      [
                                                412.8,
                                                619.2
                                      ],
                                      [
                                                436.1,
                                                625.7
                                      ],
                                      [
                                                457.4,
                                                629
                                      ]
                            ],
                            "rivers": [
                                      "M 397.3,624.1 Q 414.7,607.8 430.3,594.7",
                                      "M 331.3,601.3 Q 329.4,581.7 323.6,565.4"
                            ]
                  },
                  "madura": {
                            "d": "M 454.5,601.3 L 450.6,601.6 L 447.1,605.2 L 440.5,605.2 L 433.4,602.6 L 432.8,600.3 L 435.5,594.7 L 457,593.8 L 459,597.7 L 455.3,599.6 L 454.5,601.3 Z",
                            "mountains": [],
                            "rivers": []
                  },
                  "bali": {
                            "d": "M 485.5,635.8 L 487.5,637.5 L 490.2,642.4 L 490.4,644 L 483.2,650.8 L 481.5,656.7 L 479.7,658.3 L 478.6,657.7 L 479.5,655.7 L 479.5,653.4 L 478,649.2 L 473.7,644.6 L 469.2,643 L 467.1,639.1 L 466.5,636.2 L 467.1,634.5 L 475.6,636.8 L 479.7,632.9 L 485.5,635.8 Z",
                            "mountains": [
                                      [
                                                485.5,
                                                641.7
                                      ]
                            ],
                            "rivers": []
                  },
                  "nusatenggara": {
                            "d": "M 683.4,635.2 L 682,640.7 L 680.7,639.4 L 682.2,636.5 L 682.8,635.5 L 683.4,635.2 Z M 672.1,679.9 L 670,670.1 L 672.7,669.4 L 673.7,664.5 L 672.7,663.2 L 669.6,664.9 L 669.2,661.3 L 674.3,651.8 L 686.5,646.6 L 702.2,645.6 L 709,641.1 L 715.4,644.3 L 707.8,654.1 L 703.2,656.1 L 697.5,661.9 L 678.7,672.4 L 672.1,679.9 Z M 652.2,674.3 L 659.9,669.4 L 659.3,673.3 L 656.8,677.3 L 653.1,676.9 L 652.2,674.3 Z M 508.6,650.5 L 506.1,657.4 L 507.7,659.6 L 503.6,661 L 493.9,657.7 L 493.5,656.4 L 493.7,654.8 L 497.8,655.1 L 497.4,645 L 504,637.1 L 510.2,641.7 L 508.6,650.5 Z M 705.7,619.9 L 705.9,622.1 L 701.4,624.4 L 699.3,629 L 692.3,626.7 L 686.3,630 L 687.1,624.7 L 689.6,619.5 L 694.4,621.2 L 702,616.6 L 705.7,619.9 Z M 662.4,635.2 L 663,637.1 L 665.9,635.8 L 671.7,636.5 L 673.1,637.5 L 673.3,641.4 L 659.9,645.3 L 658.8,644.3 L 658.2,643.3 L 659.7,640.4 L 658.9,638.8 L 659.7,636.5 L 662.4,635.2 Z M 627.7,650.5 L 621.7,654.4 L 614.3,655.1 L 605.8,660 L 604.6,657.4 L 601.1,657 L 599.6,660.6 L 596.9,659.6 L 594.9,661 L 584.5,656.7 L 580,657.4 L 576.1,656.1 L 572,658.7 L 570.1,653.4 L 571.5,644.3 L 573,645 L 580.6,639.1 L 585.6,638.4 L 601.9,649.5 L 612,645.6 L 618.8,651.2 L 621.7,649.2 L 623.3,644.6 L 629.1,640.4 L 630.4,637.8 L 627.3,636.8 L 629.1,633.6 L 630.4,633.9 L 631.6,635.5 L 632,641.4 L 628.3,646.3 L 629.1,648.9 L 627.7,650.5 Z M 574,675.6 L 578.1,679.9 L 579.4,684.4 L 583.5,685.1 L 588.9,694.6 L 589.9,697.2 L 587.4,702.7 L 582.3,705.3 L 578.6,703.7 L 574.8,699.8 L 572.4,694.9 L 566,688.4 L 555.9,686.4 L 553.6,680.2 L 557.9,675.6 L 566.2,674.7 L 569.9,675.6 L 572.6,673 L 574,675.6 Z M 539.7,641.1 L 540.6,642.4 L 544.5,639.4 L 546.8,639.7 L 548.8,644.3 L 549.5,641.4 L 553,640.4 L 554.2,641.7 L 555.2,648.9 L 556.9,652.5 L 554.4,655.1 L 552.5,653.4 L 549.5,654.4 L 551.3,657 L 550.7,658 L 548,657 L 544.3,658.7 L 542.8,657 L 542.4,652.5 L 537.5,658.7 L 529.8,660.6 L 525.5,663.6 L 519.7,664.2 L 516.8,666.5 L 511.5,663.6 L 511.3,652.5 L 512.3,647.9 L 518.7,642.7 L 522.6,644.6 L 526.7,644.6 L 531.3,653.8 L 534.4,654.4 L 536.9,651.8 L 539.1,651.8 L 539.5,649.9 L 536.9,645.9 L 534.6,645.6 L 531.5,641.7 L 530,637.1 L 530.3,635.5 L 533.4,633.6 L 537.3,634.5 L 539.7,641.1 Z M 669.2,661.3 L 669.6,664.9 L 672.7,663.2 L 673.7,664.5 L 672.7,669.4 L 670,670.1 L 672.1,679.9 L 670,685.1 L 659.7,700.7 L 654.7,701.7 L 648.7,706.9 L 644.6,706 L 643.8,703 L 645.9,698.5 L 643.4,694.9 L 645.8,683.5 L 652.2,674.3 L 653.1,676.9 L 657.6,676.6 L 659.3,673.3 L 659.9,669.4 L 664,667.1 L 669.2,661.3 Z M 631,725.5 L 628.7,725.2 L 629.1,720.6 L 633.1,718.7 L 639.2,711.2 L 640.1,717.1 L 636.3,722.3 L 631,725.5 Z M 657,641.4 L 654.3,647.9 L 652.7,648.6 L 651.8,645 L 650,645.3 L 650.8,642 L 652.7,641.1 L 653.5,642.4 L 656,637.1 L 657.2,638.1 L 657,641.4 Z M 650,639.4 L 647.3,640.4 L 645.6,644.3 L 644.2,644.3 L 642.7,649.2 L 641.5,647.9 L 639.9,649.9 L 636.4,647.9 L 641.3,641.1 L 639.5,639.7 L 643.6,640.1 L 646.9,636.8 L 650,639.4 Z M 638.2,642 L 637.8,643.7 L 632.6,643.3 L 634.5,638.8 L 636.3,638.1 L 638.6,639.4 L 638.2,642 Z M 563.5,654.8 L 562,654.8 L 561.8,649.9 L 563.1,644.6 L 565.3,647.6 L 562.9,652.5 L 563.5,654.8 Z M 526.5,642.7 L 525.1,642 L 525.1,636.5 L 528.6,635.5 L 526.5,642.7 Z M 610.3,715.1 L 606.8,714.1 L 610.1,710.2 L 612.6,710.5 L 612.2,713.1 L 610.3,715.1 Z M 631.6,648.6 L 631,650.2 L 629.8,649.9 L 630,647.9 L 632.2,645.3 L 634.9,646.3 L 631.6,648.6 Z",
                            "mountains": [
                                      [
                                                504.9,
                                                644
                                      ],
                                      [
                                                535,
                                                638.8
                                      ],
                                      [
                                                593.2,
                                                651.8
                                      ],
                                      [
                                                680.5,
                                                658.3
                                      ]
                            ],
                            "rivers": []
                  },
                  "kalimantan": {
                            "d": "M 372.7,303.4 L 373.8,308 L 377.1,312.2 L 386.6,313.5 L 392.8,319.1 L 398.1,320.1 L 401.2,324 L 403.5,324 L 399.8,318.8 L 402.1,312.9 L 404.5,299.8 L 403.3,297.9 L 403.9,290.1 L 407.8,292 L 407.8,283.9 L 411.3,277.7 L 437.8,266.6 L 455.9,231.3 L 457,221.2 L 458.8,219.9 L 460.7,221.9 L 463.6,230.7 L 465.6,230.7 L 469.2,238.5 L 472.3,233.6 L 473.7,226.4 L 472,215.7 L 477.4,209.8 L 478.9,226.4 L 483,227.4 L 479.5,209.8 L 484.2,208.8 L 487.7,203.6 L 488.1,200.4 L 485.9,198.4 L 485,193.2 L 488.4,187 L 491.2,189.3 L 493.9,186.7 L 497.4,177.8 L 498.9,169.7 L 505.9,157 L 511.3,141.6 L 512.7,146.9 L 511.5,154 L 513.9,152.4 L 518.1,142.3 L 520.5,143.9 L 521.2,151.7 L 528.2,158.6 L 529,165.1 L 527.4,167.4 L 528,173.9 L 525.3,177.8 L 531.5,175.9 L 535,172.3 L 537.3,178.5 L 533.8,180.8 L 534.4,183.4 L 541.8,180.1 L 544.9,182.7 L 546.4,187.3 L 559.4,194.5 L 559.2,200 L 556.9,203.3 L 548,207.9 L 540,206.9 L 538.5,212.1 L 545.9,222.9 L 545.7,226.8 L 535.2,231 L 529.2,228.1 L 526.9,233.6 L 526.9,233.6 L 524.5,236.6 L 530.7,249.3 L 527.8,250.9 L 525.5,248 L 524.3,251.2 L 516.8,251.6 L 522.2,257.8 L 522.4,265.6 L 527.4,269.8 L 528,273.4 L 526.7,274.1 L 529.2,275.4 L 528,277.3 L 530.7,279.9 L 536.2,294 L 535.8,297.2 L 530.9,303.4 L 536.6,314.2 L 547.4,326.6 L 554.2,337.7 L 549.7,342.3 L 545.3,343.2 L 538.7,341.3 L 533.3,333.8 L 534.2,340.6 L 530,345.8 L 525.7,361.8 L 524.5,380.1 L 526.5,394.8 L 520.3,400 L 513.9,409.4 L 511.7,408.1 L 510.6,403.6 L 510.8,413 L 501.6,428 L 504.4,428 L 504.9,432.3 L 504.4,436.5 L 502.4,439.5 L 506.5,441.7 L 507.1,444.7 L 506.5,451.5 L 502.4,452.8 L 502.2,454.5 L 503.6,453.8 L 502.6,464.3 L 499.1,466.9 L 501.3,471.8 L 499.5,473.4 L 495.4,486.8 L 471,505.7 L 469.6,503.7 L 467.7,479.9 L 466.1,483.2 L 464,481.9 L 463.2,480.9 L 464,475.3 L 461.9,479.3 L 459,476.6 L 456.6,480.2 L 451.8,482.5 L 450.2,481.2 L 449.8,474 L 444.6,475.7 L 438.8,465.2 L 437.4,473.7 L 433.4,478 L 430.3,480.6 L 424.1,478 L 415.9,485.5 L 414.9,467.8 L 412.8,463.9 L 411.3,466.5 L 406.4,465.2 L 397.9,469.8 L 395.9,467.5 L 397.3,464.6 L 393.4,468.2 L 390.9,463.9 L 384.9,466.5 L 381.8,434.9 L 379.1,430.3 L 380.6,419.6 L 379.4,411.4 L 375.8,402.6 L 369.2,398 L 366.8,398.4 L 365.5,396.1 L 367.6,390.5 L 363.5,385.6 L 362.8,382.4 L 364.1,370 L 365.5,368.7 L 359.5,357.9 L 358.9,352.4 L 359.7,332.8 L 363,328.9 L 360.6,329.2 L 361.4,322.7 L 367.8,307 Z M 518.3,135.8 L 517.2,137.7 L 516.8,132.8 L 520.8,129.9 L 520.8,134.1 L 518.3,135.8 Z M 406.8,290.7 L 405.2,290.1 L 405.6,279.3 L 406.8,290.7 Z M 374.2,408.1 L 369.4,411.4 L 369.7,401.9 L 374.8,403.6 L 374.2,408.1 Z M 502,495.9 L 498,501.8 L 497.4,500.5 L 497.8,494.3 L 496.6,490.3 L 497.4,482.5 L 498.5,478.6 L 501.4,475.7 L 502,495.9 Z M 528.4,262.7 L 526.5,261 L 526.3,257.8 L 528.8,258.4 L 528.4,262.7 Z M 527.8,235.3 L 528.2,233.6 L 529.4,230.7 L 532.7,233 L 533.4,237.5 L 530,239.2 L 527.8,235.3 Z",
                            "borderD": "M 526.9,233.6 L 517.5,228.1 L 506.1,227.1 L 504.4,229.1 L 500.9,227.4 L 496.6,229.7 L 493.5,227.8 L 490,233 L 487.9,241.1 L 487.9,257.1 L 485.5,270.5 L 482.8,272.1 L 481.7,270.8 L 478.6,277 L 478.4,283.9 L 480.3,287.4 L 472.7,296.3 L 472.9,308 L 470.6,310.3 L 467.3,322.4 L 465,320.7 L 457.4,322 L 450,329.2 L 438.2,323 L 436.9,318.4 L 427.9,318.8 L 422.3,322.7 L 420.2,332.5 L 417.1,333.4 L 414.9,336.7 L 401.2,335.4 L 389.5,341.6 L 374.6,320.1 L 372.8,311.6 L 371.1,309.3 L 372.7,303.4",
                            "mountains": [
                                      [
                                                506.9,
                                                171.3
                                      ],
                                      [
                                                486.5,
                                                265.3
                                      ],
                                      [
                                                457.4,
                                                333.8
                                      ],
                                      [
                                                428.3,
                                                356.6
                                      ],
                                      [
                                                488.4,
                                                451.2
                                      ]
                            ],
                            "rivers": [
                                      "M 453.5,343.6 Q 408.9,363.1 364.3,372.9",
                                      "M 472.9,386 Q 467.1,434.9 467.1,477.3",
                                      "M 484.6,356.6 Q 505.9,376.2 523.4,386"
                            ]
                  },
                  "sulawesi": {
                            "d": "M 635.5,518.1 L 635.9,526.9 L 634.3,523.6 L 633,524.6 L 631.4,537.3 L 631.6,539 L 633,538 L 634.9,539.9 L 635.7,543.5 L 632.8,546.5 L 631.8,545.5 L 628.3,554.6 L 625,554.3 L 624,548.7 L 627.5,539.6 L 629.1,520.4 L 632.8,512.9 L 635.5,518.1 Z M 625,541.6 L 623.6,545.5 L 620.2,543.8 L 618.6,545.1 L 618,543.2 L 620.3,535 L 619,527.9 L 619.8,525.3 L 626.2,520.4 L 627.3,530.5 L 624.6,537.3 L 625,541.6 Z M 670.2,425.4 L 672.7,426.4 L 673.7,424.8 L 674.7,427.7 L 677,428.7 L 677,431 L 671,432.9 L 667.5,431.6 L 661.5,435.2 L 659.5,434.9 L 657.8,430.3 L 659.5,423.8 L 664.2,423.1 L 670.2,425.4 Z M 668.6,337 L 659.7,354.3 L 655.6,357.3 L 642.3,359.9 L 637.2,358.9 L 632,353.7 L 609.5,355.3 L 601.5,353.3 L 593.4,355.3 L 585,352.4 L 580.6,355 L 577.5,360.8 L 574,376.2 L 575,387.6 L 578.4,398 L 583.9,403.6 L 586.8,414.3 L 594,415.6 L 604.4,396.7 L 609.7,400.6 L 618,394.4 L 629.8,394.1 L 628.7,391.2 L 635.3,388.2 L 639.4,390.9 L 640.3,395.1 L 639.4,402.3 L 637.8,403.3 L 633,398 L 630,399 L 619,418.6 L 609.9,424.8 L 605.8,431.6 L 600.9,429.3 L 600.2,431 L 600,433.3 L 608.1,442.7 L 612.8,456.4 L 618.2,464.6 L 620.3,474 L 618.8,476.6 L 617.4,487.7 L 623.8,496.2 L 626,502.7 L 629.1,502.4 L 629.5,512.9 L 626.6,511.2 L 626.6,513.5 L 621.7,513.8 L 614.9,517.7 L 613.6,520.4 L 613.4,527.2 L 604.6,524.9 L 602.7,519.1 L 605.2,503.1 L 599.2,497.5 L 591.1,484.5 L 594.2,473.1 L 594.2,459.4 L 593,456.7 L 586.4,456.7 L 580.4,463.3 L 578.6,469.1 L 581.4,478.9 L 582.3,490.7 L 580.8,503.1 L 581.7,523.9 L 579.2,535.7 L 582.1,552 L 579.8,550.4 L 572.8,551.7 L 569.1,555.3 L 565.3,552.7 L 561.8,546.5 L 561.4,543.2 L 564.5,528.8 L 566.4,501.1 L 562.5,482.8 L 554.2,485.1 L 552.8,483.2 L 551.1,476.6 L 551.7,465.2 L 550.1,458.4 L 556.1,450.6 L 557.7,439.5 L 560.6,432.6 L 560.4,415.6 L 564.3,399.3 L 568.2,391.8 L 570.7,397.7 L 568.4,372.6 L 570.7,370.3 L 570.1,361.8 L 572,355 L 579,338 L 581.9,341.9 L 585.4,341.9 L 591.4,327.6 L 594.7,326.3 L 601.1,329.2 L 603.9,334.4 L 621.1,336.4 L 628.9,341.9 L 632.2,339 L 650,341.9 L 656.8,336.4 L 661.7,329.5 L 663,324.3 L 666.7,321.7 L 670.6,314.2 L 672.9,314.5 L 675.2,320.7 L 668.6,337 Z M 613.4,547.1 L 612.2,547.8 L 608.9,541.2 L 610.8,535 L 613.4,538 L 613.4,547.1 Z M 636.1,407.8 L 636.6,415 L 638.6,410.4 L 640.5,410.1 L 642.7,413.4 L 641.9,417 L 639.2,418.9 L 637.2,416.6 L 636.6,421.2 L 635.3,422.5 L 634.3,420.5 L 635.5,418.3 L 634.9,412.1 L 629.8,421.5 L 628.3,416.3 L 628.7,411.4 L 630.2,408.1 L 636.1,407.8 Z M 609.9,383 L 610.8,384.3 L 610.3,386 L 605.8,386.9 L 607.7,383 L 609.9,383 Z M 584.1,575.2 L 583.3,580.4 L 582.1,571.2 L 583.1,558.2 L 584.5,564.4 L 584.1,575.2 Z M 643.6,425.1 L 641.3,424.5 L 642.3,418.6 L 644,422.8 L 643.6,425.1 Z M 636.6,503.7 L 633.5,507.6 L 631.8,505 L 631.4,501.1 L 632.6,499.5 L 636.1,500.1 L 636.6,503.7 Z",
                            "mountains": [
                                      [
                                                665,
                                                330.5
                                      ],
                                      [
                                                597.1,
                                                343.6
                                      ],
                                      [
                                                568,
                                                447.9
                                      ],
                                      [
                                                604.8,
                                                464.3
                                      ],
                                      [
                                                571.9,
                                                526.2
                                      ]
                            ],
                            "rivers": []
                  },
                  "maluku": {
                            "d": "M 783.5,369.7 L 792.6,374.5 L 793.8,379.1 L 792.2,381.7 L 789.1,380.4 L 787.3,381.4 L 783.5,377.2 L 780.9,372.3 L 779.8,372.6 L 782.5,379.1 L 785.2,380.7 L 785.2,383.4 L 782.3,384 L 781.1,379.4 L 778.4,381.7 L 777.5,378.5 L 772.4,376.5 L 773.4,372.9 L 774.7,371.9 L 776.1,372.9 L 783.5,369.7 Z M 737.7,302.8 L 734.8,303.1 L 734,301.8 L 733.2,294.6 L 735.4,289.1 L 740.6,284.8 L 742.3,289.1 L 741,297.2 L 739.6,301.1 L 737.7,302.8 Z M 731.9,423.8 L 730.1,425.4 L 723.9,424.8 L 720.4,426.1 L 717.1,423.5 L 718.5,417 L 722.2,413 L 731.9,421.8 L 731.9,423.8 Z M 691.1,449.6 L 689.8,448.6 L 687.5,437.5 L 688.6,433.9 L 690,435.2 L 689.6,440.4 L 691.3,447 L 691.1,449.6 Z M 690.6,428 L 696.6,429 L 689.4,432.3 L 680.1,432.9 L 679.1,432.9 L 678.3,429.7 L 690.6,428 Z M 793.4,630.6 L 789.5,630.6 L 788.9,626.4 L 789.9,620.2 L 790.8,619.9 L 792.2,613.3 L 793.9,612 L 797.6,605.2 L 798,602.6 L 799.6,601.6 L 801.5,604.5 L 799.6,606.8 L 800.5,612.3 L 799.2,618.5 L 794.5,626.4 L 793.4,630.6 Z M 787.2,412.7 L 784.2,412.7 L 782.9,410.8 L 780.8,401 L 785.2,398.7 L 788.7,401.3 L 787.2,412.7 Z M 723.7,341.9 L 726.6,342.6 L 728.4,335.7 L 732.1,331.8 L 732.1,326.6 L 733.2,324 L 739.4,318.8 L 742.3,318.4 L 742.5,333.4 L 734.8,340.9 L 734,345.8 L 740.8,351.7 L 742.3,355.3 L 742.3,357.9 L 746.4,362.5 L 737.7,356.9 L 731.1,354.6 L 727.6,355.3 L 726.8,359.9 L 726.8,368 L 728.6,377.8 L 733.8,393.5 L 737.3,398.7 L 734.4,398 L 733.6,395.4 L 729.9,392.8 L 726.8,383.4 L 723,377.5 L 723.3,360.2 L 720.2,353.7 L 720,349.8 L 721.4,341.9 L 719.7,339.6 L 717.9,332.5 L 717.7,328.9 L 720,321.7 L 719.8,318.4 L 721.8,309.6 L 727,299.8 L 729.7,297.9 L 726.8,307.3 L 726.8,310 L 729.2,314.2 L 729.2,326.3 L 726.8,331.8 L 721.8,337.7 L 723.7,341.9 Z M 762.9,463.3 L 767.4,466.9 L 775.1,467.2 L 778.8,471.8 L 780.8,480.2 L 782.7,481.2 L 784.2,484.8 L 783.5,495.6 L 768.1,482.8 L 764.7,478.3 L 758.3,478.3 L 758.4,481.5 L 757.5,482.2 L 747.8,478.3 L 747,475 L 744.5,476 L 741.4,481.5 L 739.1,482.2 L 737.1,481.2 L 734.4,475.3 L 731.5,472.7 L 730.5,473.4 L 729.5,478.6 L 727,483.8 L 727.6,478.6 L 726.6,474.7 L 732.8,463.3 L 748.2,462 L 749.5,462.3 L 750.7,465.6 L 756.7,460.7 L 762.9,463.3 Z M 706.9,470.4 L 710.2,473.1 L 714,480.2 L 714,488.1 L 703.6,494.3 L 694.4,487.4 L 691.3,481.2 L 690.8,473.1 L 691.9,471.1 L 694.4,472.4 L 700.8,469.8 L 706.9,470.4 Z M 714.4,386 L 711.9,386.6 L 712.1,378.8 L 715.2,378.8 L 714.4,380.1 L 715,382.4 L 714.4,386 Z M 720.6,380.1 L 722.8,385 L 721.4,389.6 L 722.4,392.2 L 725.9,393.1 L 726.6,396.1 L 725.9,397.4 L 724.3,398.4 L 721.6,394.8 L 718.5,396.1 L 718.7,390.5 L 715.4,386 L 715.8,380.7 L 716.7,380.4 L 718.3,383 L 719.1,380.7 L 720.6,380.1 Z M 734.2,489.4 L 732.7,491.7 L 731.7,491.3 L 731.9,489.7 L 728.6,492.6 L 727.6,491.7 L 727.6,489.7 L 729.4,487.1 L 735.4,484.5 L 734.2,489.4 Z M 784.4,641.1 L 782.9,642 L 787.5,633.6 L 790.6,634.9 L 785.4,638.8 L 784.4,641.1 Z M 764.7,629 L 763.5,632.2 L 762.1,631.9 L 759.8,628 L 760.2,624.1 L 764.1,624.7 L 764.7,629 Z M 725.5,633.9 L 730.9,634.9 L 731.3,636.2 L 729.4,639.1 L 725.5,636.8 L 725.5,633.9 Z M 774.5,424.8 L 775.9,428.4 L 775.1,431.6 L 775.9,433.9 L 772.6,436.5 L 765.6,434.6 L 762.7,430.7 L 767.6,427.1 L 774.5,424.8 Z M 785.4,395.1 L 783.9,397.7 L 775.5,399.7 L 777.3,396.7 L 783.5,396.1 L 783.5,394.4 L 785.4,395.1 Z M 715.4,395.1 L 712.7,394.4 L 713.6,389.9 L 714.6,389.9 L 715.4,395.1 Z",
                            "mountains": [
                                      [
                                                725.1,
                                                333.8
                                      ],
                                      [
                                                752.2,
                                                467.5
                                      ]
                            ],
                            "rivers": []
                  },
                  "papua": {
                            "d": "M 980.7,667.1 L 980.7,595.1 L 978.4,589.5 L 980.7,576.8 L 980.5,454.8 L 983.3,454.8 L 1011.2,474 L 1029.8,481.5 L 1041.6,494.3 L 1048.6,494.6 L 1060.5,511.6 L 1065.3,512.5 L 1073.6,526.9 L 1073.3,545.8 L 1098.1,562.8 L 1107.6,566 L 1113,575.5 L 1113.8,586.9 L 1099.8,588.9 L 1096.7,592.4 L 1101.2,610.4 L 1111.7,626.7 L 1119.4,633.9 L 1121.4,647.3 L 1125.6,653.4 L 1128.1,664.9 L 1140.2,664.2 L 1141.3,679.5 L 1155.9,685.7 L 1151,689.7 L 1153.2,696.2 L 1162.7,702.1 L 1172.2,703.7 L 1163.6,706.9 L 1168.3,712.8 L 1161.9,717.1 L 1156.1,714.8 L 1150.8,707.3 L 1112.4,698.1 L 1097.9,676 L 1096.1,671.4 L 1096.7,665.2 L 1094.6,666.2 L 1090.3,661.6 L 1079.7,634.2 L 1057.2,623.4 L 1056,618.5 L 1049.2,616.6 L 1047.7,620.2 L 1042,622.8 L 1032.5,613 L 1038.1,629 L 1036.2,628.7 L 1036,631.6 L 1030,630.6 L 1031.7,637.1 L 1010.6,641.1 L 1007.3,636.2 L 1004.6,637.1 L 1006.9,637.1 L 1009.6,642.7 L 1016,641.7 L 1022,645.9 L 1027.3,655.4 L 1027.1,661.9 L 1013.1,674 L 1005,668.8 L 983.6,670.4 L 980.7,667.1 Z M 872.1,390.9 L 882,393.5 L 891.3,405.2 L 887.4,409.1 L 882.4,408.1 L 879.3,396.4 L 877.2,398.4 L 873.1,394.8 L 872.1,390.9 Z M 873.9,421.5 L 898.1,426.1 L 901.4,428.4 L 888.6,431.3 L 874.2,424.1 L 873.9,421.5 Z M 859.9,555.9 L 859.9,570.9 L 857.8,577.4 L 853.9,576.1 L 848.3,567.3 L 851.2,565.7 L 851.9,559.8 L 849.2,555.9 L 851.9,555.9 L 855.2,547.1 L 857.4,547.1 L 859.9,555.9 Z M 855.8,579.7 L 851.6,593.1 L 849.2,595.1 L 847.1,592.4 L 847.5,580.7 L 849,581 L 847.7,579.4 L 847.5,571.6 L 855.8,579.7 Z M 933.2,639.4 L 928.8,644 L 916.1,643.3 L 919.6,628.3 L 924.5,616.6 L 928.8,612.3 L 937.9,610.7 L 942.1,620.8 L 938.3,632.6 L 933.2,639.4 Z M 980.5,454.8 L 980.7,576.8 L 978.4,589.5 L 980.7,595.1 L 980.7,667.1 L 961.7,637.1 L 964.1,628 L 960.6,633.9 L 949.7,636.8 L 947.8,634.2 L 947.2,630 L 946,633.6 L 940.2,638.4 L 939.6,635.2 L 941,627.7 L 944.1,617.2 L 937.5,606.1 L 945.8,604.2 L 939.2,602.6 L 934.6,596 L 939.8,593.4 L 931.5,576.5 L 928.8,563.7 L 930.3,560.2 L 926.8,559.2 L 929.5,554.9 L 924.7,555.9 L 924.1,548.1 L 909,531.1 L 907.4,532.4 L 896.2,526.9 L 883.8,517.4 L 868.4,514.8 L 859.9,506.7 L 858.5,502.7 L 859.1,498.5 L 862.6,498.2 L 850.6,498.5 L 848.3,493.6 L 844.8,494.3 L 839.1,483.2 L 839.5,475.7 L 842.2,469.1 L 839.5,470.4 L 838.6,479.3 L 836,480.9 L 836.4,484.5 L 834.1,491.3 L 833.7,496.9 L 830.8,502.1 L 824.4,502.1 L 821.1,490.3 L 823.4,485.5 L 821.1,477 L 813.3,466.5 L 807.5,464.6 L 806,460.7 L 811,457.1 L 820.5,460.7 L 826.5,450.9 L 829.6,449.2 L 839.5,455.1 L 840.5,449.6 L 843.6,447.6 L 843.4,444.7 L 841.3,444.4 L 843.8,438.2 L 839.7,441.1 L 825.2,443.7 L 812.6,442.7 L 806.9,434.6 L 805.2,420.5 L 793,415 L 788.3,417 L 787.2,414.7 L 790.8,407.8 L 793,396.7 L 802.7,392.5 L 809.1,384.3 L 814.1,381.4 L 823.2,383.4 L 835.1,393.5 L 844.8,393.8 L 847.5,397.4 L 846.7,402.3 L 850.4,414 L 847.5,425.8 L 849,445 L 854.3,462 L 854.7,453.8 L 856.4,451.5 L 857.6,452.5 L 858.9,465.2 L 861.6,464.6 L 863.2,475.7 L 869.6,479.6 L 874.2,478.6 L 881.4,467.5 L 884.3,458.7 L 888.8,453.8 L 891.7,443.7 L 904.9,438.5 L 906.8,435.9 L 905.9,429.7 L 919.2,417.9 L 935.5,428 L 938.6,432.3 L 957.7,446.3 L 964.6,446.3 L 973.8,449.6 L 976.3,454.8 L 980.5,454.8 Z M 940.2,643.3 L 934.6,642.7 L 933.8,640.7 L 938.4,636.2 L 940.2,643.3 Z M 864,406.2 L 861.1,403.6 L 862.6,400.3 L 864.7,403.3 L 864,406.2 Z M 824.6,562.1 L 823,565 L 828.1,542.9 L 829.2,544.2 L 828.3,551.7 L 825.4,556.9 L 824.6,562.1 Z M 822.3,560.5 L 821.1,563.7 L 819.7,562.4 L 818.8,552.7 L 820.9,554.3 L 822.3,560.5 Z",
                            "mountains": [
                                      [
                                                829.8,
                                                405.5
                                      ],
                                      [
                                                907.4,
                                                502.7
                                      ],
                                      [
                                                938.4,
                                                508.3
                                      ],
                                      [
                                                965.6,
                                                514.8
                                      ]
                            ],
                            "rivers": [
                                      "M 932.6,493.6 Q 926.8,454.5 921,418.6"
                            ]
                  },
                  "china": {
                            "d": "M 685.3,689.9 L 683.4,700.5 L 676.7,688.4 L 675.6,674.3 L 685.6,653.4 L 691.7,649.6 L 695.5,654.3 L 689.6,681.6 L 685.3,689.9 Z M 541.1,706.8 L 526.6,699.6 L 525.4,691.7 L 528,687.5 L 517.6,685.4 L 511.3,679 L 506.7,682 L 504.9,686.9 L 498.8,687.2 L 496.6,691.1 L 493,687.5 L 491.6,690.4 L 489.5,687.8 L 486.3,692.5 L 480.3,687.9 L 476.6,693.6 L 471.9,691.9 L 469.8,695.5 L 472.2,701.9 L 471.9,712.2 L 466.5,711.2 L 464.9,703 L 459.6,707.4 L 454.7,707.2 L 452.1,698.9 L 443.8,697.1 L 447.6,684.8 L 440.4,681.3 L 438.4,671.4 L 440.1,667.2 L 426,670.4 L 427.7,665.5 L 425.7,659.4 L 428.9,650 L 438.2,640.8 L 438.1,614.8 L 434.2,615.1 L 432,606.2 L 427.1,600.7 L 423.4,605 L 411.9,602.1 L 415.2,596.8 L 413.6,592.4 L 410.3,594.4 L 412.8,589.4 L 409.2,586.3 L 402,592.5 L 393.5,588.4 L 384,597.2 L 378.4,598.8 L 370.6,610.1 L 364.3,612.4 L 360.5,612 L 360.6,609.5 L 356.5,607.1 L 353.7,608.8 L 341.3,603.9 L 336.7,607.4 L 330.2,618.6 L 328.6,615.6 L 329.7,610.3 L 327.2,606.9 L 316.1,611.2 L 305.1,606.8 L 302.7,609.4 L 299.8,606.5 L 298.2,609.7 L 294.7,604.1 L 288.5,603.5 L 288.9,599.4 L 284.9,599.8 L 278.6,594.5 L 277.2,589.8 L 271.5,590.4 L 254.4,573 L 247.6,572.8 L 244.1,577.4 L 234,569.3 L 233.5,566 L 226.2,563 L 222,556.7 L 217.9,558 L 217.8,548.2 L 214.1,539.3 L 217.5,538.5 L 219.9,542.2 L 223.2,540.1 L 222,529 L 218.6,524.9 L 217.8,516.4 L 220.1,512 L 212.9,507.4 L 210.2,494.9 L 199.7,493.8 L 193.7,488.6 L 189.6,489.8 L 186.6,486.2 L 185.9,477.1 L 169.6,469.7 L 177.9,465.9 L 175.4,462.7 L 174.8,450.6 L 168.6,446.6 L 163.3,447.4 L 161.4,434.6 L 164.5,432.7 L 165.4,425.7 L 174.7,421.3 L 175,418.9 L 182.3,416.7 L 184.1,421.6 L 191.2,421 L 197.7,410.8 L 211.1,409.9 L 217.9,402.6 L 234.5,395.3 L 233.6,385.8 L 237.8,382.8 L 236.2,380.2 L 240.6,378.4 L 235.7,364.1 L 237,354.2 L 230.4,352.3 L 250.6,345.1 L 259.7,348.5 L 260.7,344.1 L 257.4,342 L 265.4,317.2 L 284.8,322.7 L 292.5,319.2 L 294.5,316.3 L 292.9,306.2 L 294.8,300.2 L 304.3,296.9 L 308.6,288.3 L 318.2,287.3 L 317.5,291.6 L 321,294.2 L 320.1,296.6 L 331.9,304.9 L 336.7,304.5 L 345.9,309.8 L 353.4,323.9 L 353.5,334.7 L 349.7,342.4 L 352.2,347.4 L 381.4,351.4 L 394.5,360.3 L 401.6,361.4 L 401.4,365 L 413.1,385 L 469.5,387.8 L 476.9,393.5 L 494,399.7 L 502.8,397.8 L 502.8,401.1 L 508.1,402 L 527.9,391.6 L 556.3,389.3 L 568,384.3 L 574.7,375.6 L 584.9,370 L 579.1,360 L 584.6,349.5 L 603.9,354.1 L 614,344.5 L 626.4,343.5 L 632.1,339.2 L 636.1,330.9 L 644.6,329.8 L 645.8,326.3 L 661.3,323.8 L 672.7,325.1 L 670.9,317.8 L 657.6,305.2 L 649.5,305.1 L 644.8,310.3 L 638.3,306.9 L 628.8,309.6 L 624.6,303 L 627.6,301.2 L 627.9,296.1 L 637.4,277.3 L 650.6,282 L 666,273.5 L 667,270.4 L 664.9,268.4 L 674.9,250.3 L 682.4,242.8 L 681.4,235.6 L 674.7,233.3 L 685,224.9 L 714.1,220.8 L 736.6,228.5 L 744.2,238.8 L 750.7,257.9 L 755,263.8 L 755.3,269.3 L 758.1,271.4 L 757.6,277.6 L 762.6,281.1 L 779.2,283.9 L 785.2,290.2 L 790.8,291.9 L 793.7,299.8 L 792.8,304.6 L 795.8,309.6 L 812.1,309.3 L 819.5,303.3 L 832.1,299.3 L 836.2,301.2 L 835.2,304.6 L 837.2,309.3 L 830.8,315.6 L 827.4,331.5 L 820,343 L 819.1,348.5 L 817.2,350 L 805.2,345.4 L 795.6,352.7 L 798.6,364.6 L 798.6,375 L 796.5,382.3 L 789.4,384.9 L 791.2,387.3 L 783.6,380.8 L 781.4,389.1 L 777.7,389.3 L 772.8,395.3 L 763,396.1 L 765.8,401.9 L 764.3,405.2 L 748.7,400.1 L 740.4,412.6 L 728.2,419.3 L 721.4,427.5 L 705.5,432.4 L 687.5,445.4 L 686.4,442.7 L 692.7,439.8 L 694.3,435.5 L 688.3,435.5 L 688.2,433.1 L 699.1,418.7 L 694.4,411.6 L 687.2,412.6 L 679.5,422.8 L 667.4,430.1 L 662.9,438.7 L 649.6,439.5 L 647.1,446.2 L 648.2,450.3 L 652.1,453.9 L 662.4,456 L 664.1,461.2 L 662.5,466.8 L 664.3,468.8 L 671.5,469.5 L 677,461.5 L 682.4,459.2 L 692.3,464.8 L 703.7,465.7 L 700,474.4 L 695.5,472.4 L 683.1,477.4 L 684.2,479.7 L 681.2,485 L 676.1,483.9 L 677.4,487.3 L 667.8,497.6 L 665,504.4 L 677.1,513.2 L 683.8,532.2 L 683.7,537.6 L 689,541.1 L 694.7,550.4 L 692.7,552 L 679.9,546 L 674.5,548.6 L 682,547.9 L 692.5,558 L 694.9,564 L 683.2,572.7 L 676.4,574.3 L 679.7,573.4 L 681.1,576 L 688.1,573.4 L 697.1,579.9 L 690.8,585.9 L 695,583.6 L 695.9,585.7 L 695.4,591.2 L 693.2,589.2 L 690.2,591.2 L 692.6,593 L 690.4,598.6 L 691.9,603.9 L 686.9,603.3 L 682.4,608.2 L 680.9,617.3 L 675.1,628.5 L 669.6,626.7 L 672.8,633.6 L 668.2,637.9 L 664.6,636.8 L 669.9,638.7 L 669.9,647.9 L 665.1,647 L 666.3,650.3 L 662.9,650.6 L 662.1,654.9 L 659.1,656.2 L 659.3,659.6 L 650.3,661.9 L 652.7,665.2 L 645.1,675.2 L 640,674.3 L 635.1,684.9 L 624.4,688.4 L 621.1,686.9 L 617.2,689.9 L 615,687.9 L 613.9,691.3 L 607.9,691.6 L 602.5,682.6 L 600.4,685.5 L 602.8,696 L 598.4,698.1 L 597.7,696.1 L 596.6,700.2 L 592.2,702.7 L 590,699.6 L 589,703.3 L 585,701.6 L 569.9,711.3 L 568.1,709.3 L 565.3,715.4 L 569.2,721.8 L 567.4,725.3 L 562.3,724.2 L 559.8,715.7 L 562.8,707.2 L 558.8,704 L 557.4,707.2 L 553.4,707.8 L 553.6,705.5 L 546.8,700.8 L 547,704.9 L 541.1,706.8 Z M 573.4,729.8 L 574.7,734.8 L 564.4,753.2 L 558.3,756.7 L 549.2,751.8 L 548.7,740.7 L 555.4,731.5 L 570.1,730 L 570.8,727.5 L 573.4,729.8 Z",
                            "mountains": [
                                      [
                                                308.2,
                                                609.8
                                      ],
                                      [
                                                254,
                                                494.6
                                      ],
                                      [
                                                353.5,
                                                532.5
                                      ],
                                      [
                                                475.1,
                                                562.8
                                      ],
                                      [
                                                563.6,
                                                517.3
                                      ],
                                      [
                                                751.5,
                                                396
                                      ]
                            ],
                            "rivers": [
                                      "M 397.7,502.1 Q 508.3,487 652,459.7",
                                      "M 419.8,547.6 Q 541.5,570.4 690.7,556.7"
                            ]
                  },
                  "sebatik": {
                            "d": "M 282.5,472.3 L 304.1,416.3 L 345.7,371.5 L 402.8,337.9 L 464.5,319.2 L 526.2,341.6 L 572.5,378.9 L 628.1,408.8 L 680.5,442.4 L 714.5,476 L 726.8,520.8 L 711.4,554.4 L 689.8,580.5 L 702.1,617.9 L 733,658.9 L 742.2,711.2 L 714.5,759.7 L 674.3,789.6 L 618.8,800.8 L 560.2,789.6 L 510.8,748.5 L 464.5,696.3 L 424.4,651.5 L 375,621.6 L 331.8,591.7 L 301,546.9 L 285.5,505.9 L 282.5,472.3 Z M 237.7,728 L 288.6,685.1 L 344.2,677.6 L 390.5,714.9 L 402.8,778.4 L 362.7,826.9 L 294.8,834.4 L 242.3,789.6 L 237.7,728 Z",
                            "borderD": "M 260.9,500.8 L 739.1,500.8",
                            "mountains": [
                                      [
                                                484.6,
                                                517.1
                                      ],
                                      [
                                                546.3,
                                                546.9
                                      ],
                                      [
                                                422.9,
                                                448
                                      ]
                            ],
                            "rivers": [
                                      "M 492.3,550.7 Q 600.3,588 692.9,606.7",
                                      "M 461.4,513.3 Q 384.3,550.7 322.6,588"
                            ]
                  },
                  "sunda_strait": {
                            "d": "M 144.2,355.7 L 178.1,244.3 L 296.7,295.7 L 364.5,325.7 L 432.2,244.3 L 508.5,270 L 559.3,338.6 L 618.6,381.4 L 665.2,364.3 L 694.8,312.9 L 694.8,244.3 L 144.2,244.3 L 144.2,355.7 Z M 703.3,398.6 L 813.4,407.1 L 855.8,510 L 855.8,827.1 L 550.8,810 L 436.5,792.9 L 428,758.6 L 483.1,715.7 L 533.9,762.9 L 584.7,711.4 L 631.3,638.6 L 686.4,578.6 L 694.8,484.3 L 703.3,398.6 Z M 398.4,655.7 L 449.2,647.1 L 466.1,690 L 423.8,711.4 L 389.9,681.4 L 398.4,655.7 Z M 525.4,398.6 L 559.3,398.6 L 567.8,424.3 L 533.9,432.9 L 516.9,415.7 L 525.4,398.6 Z M 542.4,372.9 L 567.8,372.9 L 572,394.3 L 542.4,394.3 L 542.4,372.9 Z M 500,488.6 L 521.2,484.3 L 525.4,505.7 L 504.2,510 L 495.8,497.1 L 500,488.6 Z",
                            "mountains": [
                                      [
                                                593.2,
                                                338.6
                                      ],
                                      [
                                                508.5,
                                                497.1
                                      ],
                                      [
                                                745.6,
                                                497.1
                                      ]
                            ],
                            "rivers": [
                                      "M 775.3,561.4 Q 732.9,510 699.1,484.3"
                            ]
                  }
        },

        createGeoIsland(parent, regionOrPath, opts = {}) {
            if (!isDomParent(parent)) return null;
            const preset = typeof regionOrPath === 'string' && Kantor2D.GEO_COASTLINES[regionOrPath]
                ? Kantor2D.GEO_COASTLINES[regionOrPath]
                : { d: String(regionOrPath || ''), mountains: opts.mountains || [], rivers: opts.rivers || [] };
            if (!preset.d) return null;

            const uid = 'ka-geo-' + Math.floor(Math.random() * 1e6);
            const g = Kantor2D.svgEl('g', {
                class: 'ka-geo-island',
                transform: opts.transform || '',
            }, parent);

            const ownerSvg = parent.ownerSVGElement || (parent.tagName && parent.tagName.toLowerCase() === 'svg' ? parent : null);
            let landFill = opts.fill || '#F3EBD6';
            if (ownerSvg && !opts.fill) {
                let defs = ownerSvg.querySelector('defs');
                if (!defs) defs = Kantor2D.svgEl('defs', {}, ownerSvg);
                const lg = Kantor2D.svgEl('linearGradient', { id: uid + '-land', x1: '0%', y1: '0%', x2: '100%', y2: '100%' }, defs);
                Kantor2D.svgEl('stop', { offset: '0%', 'stop-color': '#F7F1E1' }, lg);
                Kantor2D.svgEl('stop', { offset: '55%', 'stop-color': '#EFE4CA' }, lg);
                Kantor2D.svgEl('stop', { offset: '100%', 'stop-color': '#E2D2B1' }, lg);
                landFill = `url(#${uid}-land)`;
            }

            // Layer 1: 3-tier coastal bathymetry shelf + delicate dashed continental shelf contour
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#DFEEF5', 'stroke-width': String(opts.shelfOuter ?? 28), 'stroke-linejoin': 'round', opacity: '0.42' }, g);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#C6DFEC', 'stroke-width': String(opts.shelfInner ?? 13), 'stroke-linejoin': 'round', opacity: '0.62' }, g);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#5C88A6', 'stroke-width': '1.2', 'stroke-dasharray': '5 5', 'stroke-linejoin': 'round', opacity: '0.32', transform: 'translate(0 0) scale(1)' }, g);

            // Layer 2: Soft 2.5D depth shadow
            Kantor2D.svgEl('path', { d: preset.d, fill: '#1E3A5F', opacity: '0.20', transform: 'translate(5 7)' }, g);

            // Layer 3: Parchment base landmass + clipped hypsometric contour shading
            let clipAttr = {};
            if (ownerSvg) {
                let defs = ownerSvg.querySelector('defs');
                if (!defs) defs = Kantor2D.svgEl('defs', {}, ownerSvg);
                const cp = Kantor2D.svgEl('clipPath', { id: uid + '-clip' }, defs);
                Kantor2D.svgEl('path', { d: preset.d }, cp);
                clipAttr = { 'clip-path': `url(#${uid}-clip)` };
            }
            Kantor2D.svgEl('path', { d: preset.d, fill: landFill, stroke: 'none' }, g);
            // Subtle inner coastal rim highlight + hypsometric contour rings clipped inside landmass
            const reliefG = Kantor2D.svgEl('g', { ...clipAttr, 'pointer-events': 'none' }, g);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#D4C29E', 'stroke-width': '14', 'stroke-linejoin': 'round', opacity: '0.45' }, reliefG);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#BFA980', 'stroke-width': '1.4', 'stroke-dasharray': '8 4', 'stroke-linejoin': 'round', opacity: '0.42', transform: 'translate(3 3)' }, reliefG);

            // Layer 4: Super-detailed topographic shaded mountain ridges, optional volcanoes, branching rivers & lake
            const topoG = Kantor2D.svgEl('g', { ...clipAttr, 'pointer-events': 'none' }, g);
            if (opts.showTopography !== false) {
                const mList = Array.isArray(opts.mountains) ? opts.mountains : (preset.mountains || []);
                mList.forEach(([mx, my], idx) => {
                    const s = idx % 2 === 0 ? 1.05 : 0.85;
                    // Highland soft halo behind mountain range
                    Kantor2D.svgEl('ellipse', {
                        cx: mx, cy: my + 2, rx: 18 * s, ry: 11 * s,
                        fill: '#CBB68D', opacity: '0.26',
                    }, topoG);
                    // Sunlit organic alpine massif left flank
                    Kantor2D.svgEl('path', {
                        d: `M ${mx - 15 * s},${my + 7 * s} Q ${mx - 6 * s},${my - 6 * s} ${mx},${my - 8 * s} Q ${mx + 1 * s},${my + 1 * s} ${mx + 2 * s},${my + 7 * s} Z`,
                        fill: '#F5EBD4', opacity: '0.88',
                    }, topoG);
                    // Shaded SE slope (Swiss hillshade)
                    Kantor2D.svgEl('path', {
                        d: `M ${mx},${my - 8 * s} Q ${mx + 7 * s},${my - 3 * s} ${mx + 15 * s},${my + 7 * s} Q ${mx + 6 * s},${my + 8 * s} ${mx + 2 * s},${my + 7 * s} Q ${mx + 1 * s},${my + 1 * s} ${mx},${my - 8 * s} Z`,
                        fill: '#9E845E', opacity: '0.55',
                    }, topoG);
                    // Delicate curved ridge crest stroke
                    Kantor2D.svgEl('path', {
                        d: `M ${mx - 14 * s},${my + 6 * s} Q ${mx - 4 * s},${my - 7 * s} ${mx},${my - 8 * s} Q ${mx + 5 * s},${my - 4 * s} ${mx + 14 * s},${my + 6 * s}`,
                        fill: 'none', stroke: '#6E5A3E', 'stroke-width': '1.2', 'stroke-linecap': 'round', opacity: '0.72',
                    }, topoG);
                    if (opts.showVolcanoes && idx % 2 === 0) {
                        Kantor2D.svgEl('circle', { cx: mx, cy: my - 8 * s, r: 2.6, fill: '#DC2626', stroke: '#FFFDF7', 'stroke-width': '1' }, topoG);
                    }
                });

                const rList = Array.isArray(opts.rivers) ? opts.rivers : (preset.rivers || []);
                rList.forEach((rd) => {
                    // Subtle river valley halo + crisp main river channel
                    Kantor2D.svgEl('path', {
                        d: rd, fill: 'none', stroke: '#A8CBE0', 'stroke-width': '4.2', 'stroke-linecap': 'round', opacity: '0.32',
                    }, topoG);
                    Kantor2D.svgEl('path', {
                        d: rd, fill: 'none', stroke: '#4F84A8', 'stroke-width': '1.8', 'stroke-linecap': 'round', opacity: '0.75',
                    }, topoG);
                });

                if (preset.lake) {
                    const lk = preset.lake;
                    Kantor2D.svgEl('ellipse', {
                        cx: lk.cx, cy: lk.cy, rx: lk.rx + 3, ry: lk.ry + 2,
                        transform: lk.rot ? `rotate(${lk.rot} ${lk.cx} ${lk.cy})` : '',
                        fill: '#C4DFEE', opacity: '0.55',
                    }, topoG);
                    Kantor2D.svgEl('ellipse', {
                        cx: lk.cx, cy: lk.cy, rx: lk.rx, ry: lk.ry,
                        transform: lk.rot ? `rotate(${lk.rot} ${lk.cx} ${lk.cy})` : '',
                        fill: '#6FA3C2', stroke: '#2F5B78', 'stroke-width': '1.3',
                    }, topoG);
                }
            }

            // Optional translucent political tint overlay (keeps rivers & mountains visible underneath!)
            if (opts.highlightFill) {
                Kantor2D.svgEl('path', {
                    d: preset.d,
                    fill: opts.highlightFill,
                    opacity: String(opts.highlightOpacity ?? 0.36),
                }, g);
            }

            // Layer 4b: Optional internal political border (e.g. Borneo / Sebatik 4°10' LU)
            if (preset.borderD && opts.showBorder !== false) {
                Kantor2D.svgEl('path', {
                    d: preset.borderD,
                    fill: 'none',
                    stroke: opts.borderColor || '#DC2626',
                    'stroke-width': String(opts.borderWidth ?? 2.2),
                    'stroke-dasharray': opts.borderDash || '7 5',
                    'stroke-linecap': 'round',
                    opacity: '0.82',
                }, g);
            }

            // Layer 5: Crisp slate ink coastline
            Kantor2D.svgEl('path', {
                d: preset.d,
                fill: 'none',
                stroke: opts.stroke || '#334155',
                'stroke-width': String(opts.strokeWidth ?? 2.4),
                'stroke-linejoin': 'round',
            }, g);

            return g;
        },

        createDetailedHouse25D(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const mode = String(opts.mode || 'exterior'); // 'exterior' | 'cutaway_border'
            const g = Kantor2D.svgEl('g', {
                class: 'ka-house-25d',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);

            if (mode === 'cutaway_border') {
                const w = Number(opts.width ?? 420);
                const h = Number(opts.height ?? 440);
                const hw = w / 2, hh = h / 2;
                const splitY = opts.splitY !== undefined ? Number(opts.splitY) : 0;
                // Cast shadow + timber deck border around house
                Kantor2D.svgEl('rect', { x: -hw + 12, y: -hh + 14, width: w, height: h, rx: 14, fill: '#1E293B', opacity: '0.24' }, g);
                Kantor2D.svgEl('rect', { x: -hw - 16, y: -hh - 16, width: w + 32, height: h + 32, rx: 14, fill: '#D9C5A0', stroke: '#947D56', 'stroke-width': '2' }, g);
                // North vs South floor zoning (e.g. Dapur Utara vs Ruang Tamu Selatan)
                const northH = Math.max(80, Math.min(h - 80, hh + splitY));
                const southH = h - northH;
                Kantor2D.svgEl('rect', { x: -hw, y: -hh, width: w, height: northH, fill: opts.northFloor || '#E2ECEF' }, g);
                Kantor2D.svgEl('rect', { x: -hw, y: splitY, width: w, height: southH, fill: opts.southFloor || '#F6E7D2' }, g);
                // Ceramic tile grid
                const tileG = Kantor2D.svgEl('g', { stroke: '#64748B', 'stroke-opacity': '0.18', 'stroke-width': '1' }, g);
                for (let tx = -hw + 42; tx < hw; tx += 42) Kantor2D.svgEl('line', { x1: tx, y1: -hh, x2: tx, y2: hh }, tileG);
                for (let ty = -hh + 42; ty < hh; ty += 42) Kantor2D.svgEl('line', { x1: -hw, y1: ty, x2: hw, y2: ty }, tileG);
                // North kitchen appliances: 2-door fridge + granite countertop + gas stove with pot/steam + double sink & faucet
                Kantor2D.svgEl('rect', { x: -hw + 14, y: -hh + 14, width: 50, height: 48, rx: 6, fill: '#E2E8F0', stroke: '#475569', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('line', { x1: -hw + 38, y1: -hh + 14, x2: -hw + 38, y2: -hh + 62, stroke: '#94A3B8', 'stroke-width': '1.5' }, g);
                Kantor2D.svgEl('line', { x1: -hw + 34, y1: -hh + 28, x2: -hw + 34, y2: -hh + 48, stroke: '#475569', 'stroke-width': '2', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('line', { x1: -hw + 42, y1: -hh + 28, x2: -hw + 42, y2: -hh + 48, stroke: '#475569', 'stroke-width': '2', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 70, y: -hh + 14, width: w - 84, height: 54, rx: 5, fill: '#475569', stroke: '#1E293B', 'stroke-width': '2' }, g);
                // Stove unit + grates + simmering cooking pot + cutting board
                Kantor2D.svgEl('rect', { x: -hw + 80, y: -hh + 20, width: 102, height: 42, rx: 5, fill: '#0F172A', stroke: '#94A3B8', 'stroke-width': '1.5' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 106, cy: -hh + 41, r: 14, fill: '#1E293B', stroke: '#38BDF8', 'stroke-width': '2', opacity: '0.85' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 106, cy: -hh + 41, r: 10, fill: '#F97316', stroke: '#FDBA74', 'stroke-width': '1.8' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 93, y: -hh + 38, width: 26, height: 6, rx: 3, fill: '#CBD5E1' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 154, cy: -hh + 41, r: 12, fill: '#1E293B', stroke: '#64748B', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 154, cy: -hh + 41, r: 7, fill: '#0F172A', stroke: '#94A3B8', 'stroke-width': '1.2' }, g);
                // Wooden cutting board w/ chef knife & sliced carrot/greens
                Kantor2D.svgEl('rect', { x: -hw + 194, y: -hh + 24, width: 36, height: 32, rx: 5, fill: '#D97706', stroke: '#78350F', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('path', { d: `M ${-hw + 201},${-hh + 33} L ${-hw + 216},${-hh + 45}`, stroke: '#E2E8F0', 'stroke-width': '3', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('ellipse', { cx: -hw + 218, cy: -hh + 33, rx: 5, ry: 3.5, fill: '#EF4444' }, g);
                Kantor2D.svgEl('ellipse', { cx: -hw + 205, cy: -hh + 47, rx: 4.5, ry: 3, fill: '#22C55E' }, g);
                // Stainless sink + faucet + dish rack
                Kantor2D.svgEl('rect', { x: hw - 140, y: -hh + 20, width: 112, height: 42, rx: 6, fill: '#CBD5E1', stroke: '#475569', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 130, y: -hh + 26, width: 46, height: 30, rx: 4, fill: '#7DD3FC', opacity: '0.8', stroke: '#0284C7', 'stroke-width': '1.2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 76, y: -hh + 26, width: 38, height: 30, rx: 4, fill: '#94A3B8', opacity: '0.65' }, g);
                Kantor2D.svgEl('path', { d: `M ${hw - 84},${-hh + 20} Q ${hw - 84},${-hh + 34} ${hw - 102},${-hh + 34}`, fill: 'none', stroke: '#F8FAFC', 'stroke-width': '3.5', 'stroke-linecap': 'round' }, g);
                // Kitchen wooden dining table + 4 curved architectural chairs + dinnerware & cutlery
                [[-44, -hh + 72, 1], [16, -hh + 72, 1], [-44, -hh + 158, -1], [16, -hh + 158, -1]].forEach(([cx, cy, dir]) => {
                    Kantor2D.svgEl('rect', { x: cx, y: cy, width: 28, height: 14, rx: 5, fill: '#B45309', stroke: '#451A03', 'stroke-width': '1.5' }, g);
                    Kantor2D.svgEl('path', { d: `M ${cx - 1},${cy + (dir > 0 ? 3 : 11)} Q ${cx + 14},${cy + (dir > 0 ? -5 : 19)} ${cx + 29},${cy + (dir > 0 ? 3 : 11)}`, fill: 'none', stroke: '#451A03', 'stroke-width': '3.5', 'stroke-linecap': 'round' }, g);
                });
                Kantor2D.svgEl('rect', { x: -70, y: -hh + 88, width: 140, height: 68, rx: 12, fill: '#92400E', stroke: '#451A03', 'stroke-width': '2.5' }, g);
                Kantor2D.svgEl('rect', { x: -60, y: -hh + 96, width: 120, height: 52, rx: 8, fill: '#A16207', opacity: '0.35' }, g);
                Kantor2D.svgEl('line', { x1: -54, y1: -hh + 110, x2: 54, y2: -hh + 110, stroke: '#B45309', 'stroke-opacity': '0.5', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('line', { x1: -54, y1: -hh + 134, x2: 54, y2: -hh + 134, stroke: '#B45309', 'stroke-opacity': '0.5', 'stroke-width': '1.4' }, g);
                [-38, 38].forEach((px) => {
                    Kantor2D.svgEl('ellipse', { cx: px, cy: -hh + 122, rx: 12, ry: 10, fill: '#FFFBEB', stroke: '#CBD5E1', 'stroke-width': '1.5' }, g);
                    Kantor2D.svgEl('ellipse', { cx: px, cy: -hh + 122, rx: 6.5, ry: 5, fill: '#FDE68A' }, g);
                    Kantor2D.svgEl('line', { x1: px + 14, y1: -hh + 115, x2: px + 14, y2: -hh + 129, stroke: '#E2E8F0', 'stroke-width': '1.8', 'stroke-linecap': 'round' }, g);
                });
                Kantor2D.svgEl('ellipse', { cx: 0, cy: -hh + 122, rx: 14, ry: 9, fill: '#F8FAFC', stroke: '#78350F', 'stroke-width': '1.5' }, g);
                Kantor2D.svgEl('ellipse', { cx: 0, cy: -hh + 122, rx: 9, ry: 5, fill: '#F59E0B' }, g);
                // South living room: woven rug with ornate border, curved sofas w/ armrests & throw pillows, TV, tea set & organic potted palm
                const rugTop = Math.max(splitY + 26, 22);
                const rugH = hh - Math.max(splitY + 52, 48);
                Kantor2D.svgEl('rect', { x: -hw + 68, y: rugTop, width: w - 136, height: rugH, rx: 10, fill: '#FEF3C7', stroke: '#D97706', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 78, y: rugTop + 10, width: w - 156, height: Math.max(24, rugH - 20), rx: 6, fill: '#FDE68A', opacity: '0.65', stroke: '#B45309', 'stroke-width': '1.4', 'stroke-dasharray': '5 4' }, g);
                // Left 3-cushion sofa w/ rolled armrests, backrest & throw pillows
                Kantor2D.svgEl('rect', { x: -hw + 16, y: hh - 148, width: 52, height: 114, rx: 12, fill: '#991B1B', stroke: '#450A0A', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 16, y: hh - 148, width: 16, height: 114, rx: 7, fill: '#7F1D1D' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 18, y: hh - 148, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 18, y: hh - 45, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                [-133, -99, -65].forEach((sy) => {
                    Kantor2D.svgEl('rect', { x: -hw + 34, y: hh + sy, width: 30, height: 28, rx: 6, fill: '#DC2626', stroke: '#7F1D1D', 'stroke-width': '1.2' }, g);
                });
                Kantor2D.svgEl('rect', { x: -hw + 36, y: hh - 129, width: 15, height: 15, rx: 4, fill: '#FBBF24', transform: `rotate(-14 ${-hw + 43} ${hh - 121})` }, g);
                // Right 2-cushion loveseat w/ armrests & pillow
                Kantor2D.svgEl('rect', { x: hw - 68, y: hh - 142, width: 52, height: 102, rx: 12, fill: '#991B1B', stroke: '#450A0A', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 32, y: hh - 142, width: 16, height: 102, rx: 7, fill: '#7F1D1D' }, g);
                Kantor2D.svgEl('rect', { x: hw - 66, y: hh - 142, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 66, y: hh - 51, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                [-128, -84].forEach((sy) => {
                    Kantor2D.svgEl('rect', { x: hw - 64, y: hh + sy, width: 30, height: 34, rx: 6, fill: '#DC2626', stroke: '#7F1D1D', 'stroke-width': '1.2' }, g);
                });
                Kantor2D.svgEl('rect', { x: hw - 52, y: hh - 122, width: 15, height: 15, rx: 4, fill: '#FBBF24', transform: `rotate(16 ${hw - 45} ${hh - 115})` }, g);
                // TV cabinet / floor console + coffee table w/ curved ceramic teapot & saucer cups + organic corner palm
                Kantor2D.svgEl('rect', { x: -66, y: hh - 50, width: 132, height: 32, rx: 6, fill: '#78350F', stroke: '#451A03', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -38, y: hh - 43, width: 76, height: 12, rx: 3, fill: '#0F172A', stroke: '#475569', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('rect', { x: -52, y: Math.max(splitY + 42, 46), width: 104, height: 50, rx: 9, fill: '#78350F', stroke: '#451A03', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -38, y: Math.max(splitY + 49, 53), width: 76, height: 36, rx: 5, fill: '#A16207', opacity: '0.55' }, g);
                const coffeeCy = Math.max(splitY + 67, 71);
                Kantor2D.svgEl('path', { d: `M -24,${coffeeCy} Q -24,${coffeeCy - 9} -13,${coffeeCy - 9} Q -4,${coffeeCy - 9} -4,${coffeeCy} Q -4,${coffeeCy + 9} -13,${coffeeCy + 9} Q -24,${coffeeCy + 9} -24,${coffeeCy} Z M -4,${coffeeCy - 3} L 2,${coffeeCy - 6}`, fill: '#F8FAFC', stroke: '#451A03', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('ellipse', { cx: 18, cy: coffeeCy - 6, rx: 6, ry: 5, fill: '#FFFBEB', stroke: '#451A03', 'stroke-width': '1.1' }, g);
                Kantor2D.svgEl('ellipse', { cx: 18, cy: coffeeCy + 8, rx: 6, ry: 5, fill: '#FFFBEB', stroke: '#451A03', 'stroke-width': '1.1' }, g);
                // Organic scalloped palm/monstera houseplant in terracotta pot
                const px = hw - 32, py = hh - 26;
                Kantor2D.svgEl('ellipse', { cx: px, cy: py, rx: 12, ry: 11, fill: '#B45309', stroke: '#78350F', 'stroke-width': '1.6' }, g);
                Kantor2D.svgEl('path', { d: `M ${px},${py} Q ${px - 18},${py - 12} ${px - 14},${py - 2} Q ${px - 10},${py + 6} ${px},${py} M ${px},${py} Q ${px + 17},${py - 12} ${px + 13},${py + 1} Q ${px + 8},${py + 8} ${px},${py} M ${px},${py} Q ${px - 3},${py - 20} ${px + 6},${py - 14} Q ${px + 10},${py - 6} ${px},${py}`, fill: '#16A34A', stroke: '#052E16', 'stroke-width': '1.2' }, g);
                // Welcome mat at threshold
                Kantor2D.svgEl('rect', { x: -32, y: hh + 5, width: 64, height: 14, rx: 4, fill: '#B45309', stroke: '#451A03', 'stroke-width': '1.5' }, g);
                // Thick structural walls + doorway gap + swing arc
                const wt = 12;
                Kantor2D.svgEl('path', {
                    d: `M ${-hw},${-hh} L ${hw},${-hh} L ${hw},${hh} L 42,${hh} M -42,${hh} L ${-hw},${hh} Z`,
                    fill: 'none', stroke: '#3F2E21', 'stroke-width': String(wt), 'stroke-linejoin': 'miter', 'stroke-linecap': 'square',
                }, g);
                // Door swing arc at south entry
                Kantor2D.svgEl('path', { d: `M -40,${hh} A 76 76 0 0 1 36,${hh - 76}`, fill: 'none', stroke: '#78716C', 'stroke-width': '1.8', 'stroke-dasharray': '4 4' }, g);
                Kantor2D.svgEl('line', { x1: -40, y1: hh, x2: -40, y2: hh - 74, stroke: '#92400E', 'stroke-width': '5', 'stroke-linecap': 'round' }, g);
                return g;
            }

            // Default 'exterior': 2.5D Indonesian village stilt/brick house with pitched roof, timber siding, awning, porch & windows
            const roofCol = String(opts.roofColor || '#C2410C');
            const roofShade = String(opts.roofShade || '#9A3412');
            const wallCol = String(opts.wallColor || '#FEF3C7');
            const wallShade = String(opts.wallShade || '#E5D3B3');
            // Ground drop shadow
            Kantor2D.svgEl('ellipse', { cx: 8, cy: 52, rx: 86, ry: 20, fill: '#0F172A', opacity: '0.22' }, g);
            // Brick/stone plinth + stilt stairs
            Kantor2D.svgEl('polygon', { points: '-68,36 16,52 72,30 72,42 16,64 -68,48', fill: '#64748B', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('polygon', { points: '-38,44 -14,49 -14,62 -38,57', fill: '#CBD5E1', stroke: '#334155', 'stroke-width': '1.5' }, g);
            // Left sunlit wall & right shaded gable wall
            Kantor2D.svgEl('polygon', { points: '-66,-12 16,6 16,52 -66,36', fill: wallCol, stroke: '#451A03', 'stroke-width': '2', 'stroke-linejoin': 'round' }, g);
            Kantor2D.svgEl('polygon', { points: '16,6 70,-18 70,30 16,52', fill: wallShade, stroke: '#451A03', 'stroke-width': '2', 'stroke-linejoin': 'round' }, g);
            // Subtle horizontal timber clapboard texture lines
            for (let wy = 4; wy < 38; wy += 11) {
                Kantor2D.svgEl('line', { x1: -64, y1: wy - 10, x2: 14, y2: wy + 8, stroke: '#B45309', 'stroke-opacity': '0.25', 'stroke-width': '1.2' }, g);
            }
            // Paneled wooden front door + brass knob
            Kantor2D.svgEl('polygon', { points: '-36,12 -14,17 -14,48 -36,43', fill: '#78350F', stroke: '#451A03', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('circle', { cx: -18, cy: 33, r: 2.2, fill: '#FACC15' }, g);
            // Framed mullioned windows (warm glowing interior) + sun awnings
            Kantor2D.svgEl('polygon', { points: '-58,4 -42,8 -42,26 -58,22', fill: '#FDE047', stroke: '#451A03', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('line', { x1: -50, y1: 6, x2: -50, y2: 24, stroke: '#78350F', 'stroke-width': '1.5' }, g);
            Kantor2D.svgEl('polygon', { points: '28,2 56,-10 56,12 28,24', fill: '#FDE047', stroke: '#451A03', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('line', { x1: 42, y1: -4, x2: 42, y2: 18, stroke: '#78350F', 'stroke-width': '1.5' }, g);
            // Under-eave roof shadow
            Kantor2D.svgEl('polygon', { points: '-72,-10 16,10 74,-16 16,16', fill: '#1E293B', opacity: '0.28' }, g);
            // Pitched hipped terracotta roof + gable ridge
            Kantor2D.svgEl('polygon', { points: '-80,-8 -38,-56 44,-38 18,12', fill: roofCol, stroke: '#431407', 'stroke-width': '2.4', 'stroke-linejoin': 'round' }, g);
            Kantor2D.svgEl('polygon', { points: '44,-38 80,-16 18,12', fill: roofShade, stroke: '#431407', 'stroke-width': '2.4', 'stroke-linejoin': 'round' }, g);
            // Roof ridge beam + subtle tile ribs
            Kantor2D.svgEl('line', { x1: -38, y1: -56, x2: 44, y2: -38, stroke: '#FEF3C7', 'stroke-width': '3', 'stroke-linecap': 'round', opacity: '0.75' }, g);
            for (let rx = -24; rx <= 26; rx += 16) {
                Kantor2D.svgEl('line', { x1: rx, y1: -52 + (rx + 24) * 0.22, x2: rx - 22, y2: -10 + (rx + 24) * 0.25, stroke: '#7C2D12', 'stroke-opacity': '0.42', 'stroke-width': '1.5' }, g);
            }
            if (opts.label) {
                const lbl = String(opts.label);
                const bw = Math.max(96, lbl.length * 10 + 24);
                Kantor2D.svgEl('rect', { x: -bw / 2, y: -88, width: bw, height: 26, rx: 13, fill: '#0F172A', stroke: '#FACC15', 'stroke-width': '2' }, g);
                const lt = Kantor2D.svgEl('text', { x: 0, y: -70, 'text-anchor': 'middle', fill: '#FFFDF7', 'font-size': '13', 'font-weight': '800', 'font-family': "'Plus Jakarta Sans', sans-serif" }, g);
                lt.textContent = lbl;
            }
            return g;
        },

        createFoliageCluster(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const variant = String(opts.variant || 'canopy'); // 'canopy' | 'palm'
            const g = Kantor2D.svgEl('g', {
                class: 'ka-foliage-cluster',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);

            Kantor2D.svgEl('ellipse', { cx: 4, cy: 26, rx: 34, ry: 11, fill: '#0F172A', opacity: '0.20' }, g);
            if (variant === 'palm') {
                Kantor2D.svgEl('path', { d: 'M -5,26 Q -8,-6 4,-34 L 11,-34 Q 2,-4 6,26 Z', fill: '#78350F', stroke: '#451A03', 'stroke-width': '1.8' }, g);
                [[-36, -24, -14, -52], [38, -24, 18, -50], [-42, -44, -10, -48], [44, -44, 16, -46], [-18, -58, 0, -44], [24, -56, 8, -42]].forEach(([fx, fy, cx1, cy1], i) => {
                    Kantor2D.svgEl('path', {
                        d: `M 7,-34 Q ${cx1},${cy1} ${fx},${fy} Q ${cx1 + 4},${cy1 + 10} 7,-30 Z`,
                        fill: i % 2 === 0 ? '#16A34A' : '#15803D',
                        stroke: '#14532D',
                        'stroke-width': '1.4',
                    }, g);
                });
                Kantor2D.svgEl('circle', { cx: 5, cy: -29, r: 4, fill: '#92400E' }, g);
                Kantor2D.svgEl('circle', { cx: 11, cy: -28, r: 3.8, fill: '#78350F' }, g);
                return g;
            }
            // Layered scalloped forest canopy (4 depth-sorted leaf clusters + trunk)
            Kantor2D.svgEl('path', { d: 'M -7,26 L -5,-4 L -15,-14 L -9,-17 L 0,-7 L 10,-16 L 14,-12 L 5,-3 L 7,26 Z', fill: '#78350F', stroke: '#451A03', 'stroke-width': '1.8' }, g);
            const pathCanopy = 'M -30,-6 C -38,-22 -22,-36 -10,-32 C -6,-46 16,-48 22,-32 C 36,-32 40,-14 28,-4 C 34,8 16,14 4,10 C -10,16 -34,10 -30,-6 Z';
            Kantor2D.svgEl('path', { d: pathCanopy, fill: '#14532D', transform: 'translate(3 4)', opacity: '0.75' }, g);
            Kantor2D.svgEl('path', { d: pathCanopy, fill: '#15803D', stroke: '#052E16', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('path', { d: 'M -22,-12 C -26,-24 -14,-32 -4,-28 C 0,-38 14,-38 18,-26 C 24,-22 18,-10 8,-8 C -2,-4 -18,-6 -22,-12 Z', fill: '#22C55E', opacity: '0.88' }, g);
            Kantor2D.svgEl('ellipse', { cx: -5, cy: -22, rx: 12, ry: 7, fill: '#86EFAC', opacity: '0.62' }, g);
            return g;
        },

        createVolcanoIcon(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const active = opts.active !== false;
            const g = Kantor2D.svgEl('g', {
                class: 'ka-volcano-icon',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);
            // Basalt foundation + stratified flanks
            Kantor2D.svgEl('ellipse', { cx: 0, cy: 32, rx: 68, ry: 14, fill: '#334155', opacity: '0.28' }, g);
            Kantor2D.svgEl('path', { d: 'M -64,30 Q -30,8 -16,-24 L 0,-20 L 0,34 Z', fill: '#57534E', stroke: '#292524', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('path', { d: 'M 0,-20 L 16,-24 Q 30,8 64,30 L 0,34 Z', fill: '#78716C', stroke: '#292524', 'stroke-width': '2' }, g);
            // Furrowed slope ridges
            Kantor2D.svgEl('path', { d: 'M -8,-14 Q -18,10 -34,28 M 8,-14 Q 20,10 38,28', fill: 'none', stroke: '#292524', 'stroke-width': '1.5', opacity: '0.55' }, g);
            // Crater rim
            Kantor2D.svgEl('ellipse', { cx: 0, cy: -23, rx: 16, ry: 5, fill: active ? '#F97316' : '#44403C', stroke: '#292524', 'stroke-width': '2' }, g);
            if (active) {
                // Lava veins + layered ash plume
                Kantor2D.svgEl('path', { d: 'M -3,-21 Q -6,0 -12,18 M 4,-21 Q 10,-2 18,16', fill: 'none', stroke: '#EF4444', 'stroke-width': '3', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('path', { d: 'M -12,-34 C -26,-52 -16,-78 6,-76 C 24,-84 42,-64 26,-46 C 34,-34 14,-24 -12,-34 Z', fill: '#64748B', opacity: '0.75', stroke: '#334155', 'stroke-width': '1.6' }, g);
                Kantor2D.svgEl('circle', { cx: -4, cy: -50, r: 11, fill: '#94A3B8', opacity: '0.68' }, g);
                Kantor2D.svgEl('circle', { cx: 12, cy: -60, r: 14, fill: '#CBD5E1', opacity: '0.55' }, g);
            }
            return g;
        },

        createBorderPillar(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const plateText = String(opts.plateText || "4°10' LU");
            const g = Kantor2D.svgEl('g', {
                class: 'ka-border-pillar',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);
            Kantor2D.svgEl('ellipse', { cx: 4, cy: 36, rx: 32, ry: 9, fill: '#0F172A', opacity: '0.24' }, g);
            // Stepped concrete pedestal plinth
            Kantor2D.svgEl('rect', { x: -24, y: 20, width: 48, height: 14, rx: 3, fill: '#94A3B8', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('rect', { x: -18, y: 10, width: 36, height: 11, rx: 2, fill: '#CBD5E1', stroke: '#334155', 'stroke-width': '2' }, g);
            // Chamfered monument shaft + pyramid cap
            Kantor2D.svgEl('polygon', { points: '-13,-34 13,-34 15,10 -15,10', fill: '#F8FAFC', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('polygon', { points: '0,-48 15,-34 -15,-34', fill: '#DC2626', stroke: '#334155', 'stroke-width': '2' }, g);
            // Brass plaque
            Kantor2D.svgEl('rect', { x: -10, y: -22, width: 20, height: 14, rx: 2, fill: '#F59E0B', stroke: '#78350F', 'stroke-width': '1.2' }, g);
            const pt = Kantor2D.svgEl('text', { x: 0, y: -12, 'text-anchor': 'middle', fill: '#0F172A', 'font-size': '6.5', 'font-weight': '800', 'font-family': 'sans-serif' }, g);
            pt.textContent = plateText;
            return g;
        },
    };

    window.KantorMotion = KantorMotion;
    window.Kantor2D = Kantor2D;
    if (window.Kantor3D) {
        window.Kantor3D.motion = KantorMotion;
        window.Kantor3D.gsap = gsap;
    }
})();
