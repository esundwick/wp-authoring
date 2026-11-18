(function(root){
 'use strict';
 const state={isStale:(previous,current)=>!!previous&&(previous.id!==current.id||previous.title!==current.title||previous.content!==current.content)};
 if(typeof module==='object'&&module.exports)module.exports=state;
 else root.EditorialReviewState=state;
})(typeof window==='undefined'?globalThis:window);
