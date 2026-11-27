import{c as r}from"./BrandLogo.vue_vue_type_script_setup_true_lang-e83af70d.js";import{d as o,c as a,o as s,a as i,t as l,n as f}from"./app-a3cf80f5.js";/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const b=r("MenuIcon",[["line",{x1:"4",x2:"20",y1:"12",y2:"12",key:"1e0a9i"}],["line",{x1:"4",x2:"20",y1:"6",y2:"6",key:"1owob3"}],["line",{x1:"4",x2:"20",y1:"18",y2:"18",key:"yk5zj1"}]]);/**
 * @license lucide-vue-next v0.344.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const x=r("XIcon",[["path",{d:"M18 6 6 18",key:"1bl5f8"}],["path",{d:"m6 6 12 12",key:"d8bk6v"}]]),y=o({__name:"RoleBadge",props:{role:{},label:{}},setup(n){const e=n,t=a(()=>{switch(e.role){case"owner":return"bg-cafien-espresso text-cafien-offwhite border-cafien-espresso";case"admin":return"bg-cafien-roast/15 text-cafien-roast border-cafien-roast/25";case"staff":return"bg-cafien-caramel/15 text-cafien-caramel-dark border-cafien-caramel/30";case"customer":return"bg-cafien-cream-deep text-cafien-ink border-cafien-cream-deep";default:return"bg-cafien-cream text-cafien-muted border-cafien-cream-deep"}}),c=a(()=>e.label?e.label:e.role?e.role.charAt(0).toUpperCase()+e.role.slice(1):"Guest");return(d,p)=>(s(),i("span",{class:f(["inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold tracking-wide",t.value])},l(c.value),3))}});export{b as M,x as X,y as _};
