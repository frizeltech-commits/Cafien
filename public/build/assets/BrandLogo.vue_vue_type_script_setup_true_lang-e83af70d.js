import{J as l,d as k,o as n,a as s,e as f,b as w,u as y,n as i,t as p,j as d}from"./app-a3cf80f5.js";/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */var a={xmlns:"http://www.w3.org/2000/svg",width:24,height:24,viewBox:"0 0 24 24",fill:"none",stroke:"currentColor","stroke-width":2,"stroke-linecap":"round","stroke-linejoin":"round"};/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const b=e=>e.replace(/([a-z0-9])([A-Z])/g,"$1-$2").toLowerCase(),v=(e,o)=>({size:t,strokeWidth:c=2,absoluteStrokeWidth:h,color:u,class:j,...x},{attrs:m,slots:r})=>l("svg",{...a,width:t||a.width,height:t||a.height,stroke:u||a.stroke,"stroke-width":h?Number(c)*24/Number(t):c,...m,class:["lucide",`lucide-${b(e)}`],...x},[...o.map(g=>l(...g)),...r.default?[r.default()]:[]]);/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const C=v("CoffeeIcon",[["path",{d:"M17 8h1a4 4 0 1 1 0 8h-1",key:"jx4kbh"}],["path",{d:"M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z",key:"1bxrl0"}],["line",{x1:"6",x2:"6",y1:"2",y2:"4",key:"1cr9l3"}],["line",{x1:"10",x2:"10",y1:"2",y2:"4",key:"170wym"}],["line",{x1:"14",x2:"14",y1:"2",y2:"4",key:"1c5f70"}]]),B={class:"inline-flex items-center gap-3 select-none"},N={key:0,class:"flex flex-col"},V=k({__name:"BrandLogo",props:{variant:{default:"dark"},compact:{type:Boolean,default:!1},subtitle:{default:""}},setup(e){return(o,t)=>(n(),s("div",B,[f("div",{class:i(["flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-colors",e.variant==="light"?"bg-cafien-caramel/20 text-cafien-offwhite ring-1 ring-cafien-offwhite/20":"bg-cafien-espresso text-cafien-offwhite shadow-cafien-sm"]),"aria-hidden":"true"},[w(y(C),{class:"h-5 w-5 stroke-[2]"})],2),e.compact?d("",!0):(n(),s("div",N,[f("span",{class:i(["text-xl font-bold tracking-tight leading-none",e.variant==="light"?"text-cafien-offwhite":"text-cafien-espresso"])}," Cafien ",2),e.subtitle?(n(),s("span",{key:0,class:i(["mt-1 text-[11px] font-medium tracking-wider uppercase",e.variant==="light"?"text-cafien-cream/70":"text-cafien-muted"])},p(e.subtitle),3)):d("",!0)]))]))}});export{C,V as _,v as c};
