import{L as d,d as w,Q as y,c as h,o as s,a as i,e as u,g as v,u as b,n as l,t as m,j as g}from"./app-eb00ff19.js";/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */var c={xmlns:"http://www.w3.org/2000/svg",width:24,height:24,viewBox:"0 0 24 24",fill:"none",stroke:"currentColor","stroke-width":2,"stroke-linecap":"round","stroke-linejoin":"round"};/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const C=e=>e.replace(/([a-z0-9])([A-Z])/g,"$1-$2").toLowerCase(),B=(e,n)=>({size:a,strokeWidth:o=2,absoluteStrokeWidth:t,color:r,class:$,...x},{attrs:k,slots:f})=>d("svg",{...c,width:a||c.width,height:a||c.height,stroke:r||c.stroke,"stroke-width":t?Number(o)*24/Number(a):o,...k,class:["lucide",`lucide-${C(e)}`],...x},[...n.map(p=>d(...p)),...f.default?[f.default()]:[]]);/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const _=B("CoffeeIcon",[["path",{d:"M17 8h1a4 4 0 1 1 0 8h-1",key:"jx4kbh"}],["path",{d:"M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z",key:"1bxrl0"}],["line",{x1:"6",x2:"6",y1:"2",y2:"4",key:"1cr9l3"}],["line",{x1:"10",x2:"10",y1:"2",y2:"4",key:"170wym"}],["line",{x1:"14",x2:"14",y1:"2",y2:"4",key:"1c5f70"}]]),j={class:"inline-flex items-center gap-3 select-none"},L=["src"],N={key:0,class:"flex flex-col"},I=w({__name:"BrandLogo",props:{variant:{default:"dark"},compact:{type:Boolean,default:!1},subtitle:{default:""}},setup(e){const n=y(),a=h(()=>{var t;return((t=n.props.site)==null?void 0:t.shop_logo_url)??null}),o=h(()=>{var t;return((t=n.props.site)==null?void 0:t.shop_name)||"Cafien"});return(t,r)=>(s(),i("div",j,[u("div",{class:l(["flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl transition-colors",e.variant==="light"?"bg-cafien-caramel/20 text-cafien-offwhite ring-1 ring-cafien-offwhite/20":"bg-cafien-espresso text-cafien-offwhite shadow-cafien-sm"]),"aria-hidden":"true"},[a.value?(s(),i("img",{key:0,src:a.value,alt:"",width:"40",height:"40",class:"h-full w-full object-contain p-1"},null,8,L)):(s(),v(b(_),{key:1,class:"h-5 w-5 stroke-[2]"}))],2),e.compact?g("",!0):(s(),i("div",N,[u("span",{class:l(["font-display text-xl font-semibold tracking-tight leading-none",e.variant==="light"?"text-cafien-offwhite":"text-cafien-espresso"])},m(o.value),3),e.subtitle?(s(),i("span",{key:0,class:l(["mt-1 text-[11px] font-medium tracking-wide",e.variant==="light"?"text-cafien-cream/75":"text-cafien-muted"])},m(e.subtitle),3)):g("",!0)]))]))}});export{_ as C,I as _,B as c};
