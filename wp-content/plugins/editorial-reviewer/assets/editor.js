(function(wp){
 'use strict';
 const el=wp.element.createElement;
 const {useState,useRef}=wp.element;
 const {Button,Notice,Spinner}=wp.components;
 function Reviewer(){
  const current=wp.data.useSelect(select=>{const editor=select('core/editor');return {id:editor.getCurrentPostId(),title:editor.getEditedPostAttribute('title')||'',content:editor.getEditedPostContent()||'',isNew:editor.isEditedPostNew()};},[]);
  const [busy,setBusy]=useState(false),[error,setError]=useState(''),[review,setReview]=useState(null);
  const pending=useRef(false);
  const stale=window.EditorialReviewState.isStale(review&&review.snapshot,current);
  async function run(){
   if(pending.current)return;
   pending.current=true;setBusy(true);setError('');setReview(null);
   const snapshot={id:current.id,title:current.title,content:current.content};
   try{
    const result=await wp.apiFetch({path:'/editorial-reviewer/v1/review',method:'POST',data:{post_id:snapshot.id,title:snapshot.title,content:snapshot.content}});
    setReview({snapshot,findings:result.findings});
   }catch(e){setError(e.message||'The review could not complete. Please try again.');}
   finally{pending.current=false;setBusy(false);}
  }
  return el(wp.editor.PluginSidebar,{name:'editorial-review',title:'Editorial Review',icon:'welcome-write-blog'},
   el('div',{className:'editorial-review'},
    el('p',{className:'editorial-review-intro'},'A second read, with your team in control.'),
    el('p',null,'Check links and newsletter callouts against your editorial guidance.'),
    el(Button,{variant:'primary',onClick:run,disabled:busy||!current.id||current.isNew},busy?'Reviewing…':'Review draft'),
    busy&&el('p',{role:'status'},el(Spinner),' Reading your draft…'),
    current.isNew&&el('p',null,'Save this draft once before requesting a review.'),
    el('p',{className:'editorial-review-note'},'This sends the current draft, including unsaved edits, and editorial guidance to OpenRouter’s free model router. Suggestions do not change your article.'),
    error&&el(Notice,{status:'error',isDismissible:false},error),
    stale&&el(Notice,{status:'warning',isDismissible:false},'The draft has changed since this review. Run it again for current feedback.'),
    review&&review.snapshot.id===current.id&&el('div',{'aria-live':'polite'},
     el('h2',null,review.findings.length?`${review.findings.length} editorial suggestions`:'No concerns identified'),
     !review.findings.length&&el('p',null,'No issues were identified under the supplied guidance. This is not a complete editorial or factual check.'),
     review.findings.map((f,i)=>el('article',{className:'editorial-review-finding',key:i},el('h3',null,f.category),el('blockquote',null,f.passage),el('p',null,f.explanation),el('p',{className:'editorial-review-suggestion'},el('strong',null,'Try this: '),f.suggestion)))
    ),
    el('details',{className:'editorial-review-limits'},el('summary',null,'What this review can see'),el('p',null,'The title and block content in this draft. Template callouts, rendered dynamic blocks and shortcodes may be missing. Placement suggestions are editorial judgments, not measured conversion results.'))
   )
  );
 }
 wp.plugins.registerPlugin('editorial-reviewer',{render:Reviewer});
})(window.wp);
