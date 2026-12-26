"""Lesson sidebar order, responsive placement and native disclosure regression."""
from pathlib import Path
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class LessonSidebarTests(unittest.TestCase):
    def test_sidebar_with_and_without_video(self):
        script = r"""
const vm=require('node:vm'),fs=require('node:fs'),assert=require('node:assert/strict');
const full=fs.readFileSync('assets/js/engagement.js','utf8');
const start=full.indexOf("  const content=document.querySelector('.sn-single-page .sn-post-content');");
const end=full.indexOf("  const test = document.querySelector('[data-sn-level-test]');",start);
assert(start>=0&&end>start);
const source=full.slice(start,end);
function scenario(hasVideo,number,hadSidebar=true){
  class Element{
    constructor(tag,cls=''){this.tag=tag;this.className=cls;this.children=[];this.parent=null;this.textContent='';this.id='';this.hidden=false;this.attrs={};this.classList={
      contains:c=>this.className.split(' ').includes(c),
      add:c=>{if(!this.classList.contains(c))this.className+=' '+c},
      remove:c=>{this.className=this.className.split(' ').filter(x=>x!==c).join(' ')}
    }}
    detach(){if(this.parent){this.parent.children.splice(this.parent.children.indexOf(this),1);this.parent=null}}
    insert(i,n){n.detach();this.children.splice(i,0,n);n.parent=this}
    append(...nodes){for(const n of nodes)this.insert(this.children.length,n)}
    prepend(n){this.insert(0,n)}
    before(n){n.detach();this.parent.insert(this.parent.children.indexOf(this),n)}
    after(n){n.detach();this.parent.insert(this.parent.children.indexOf(this)+1,n)}
    contains(n){return this===n||this.children.some(c=>c.contains(n))}
    closest(selector){if(selector==='.sn-lesson-cta,.sn-lesson-audio')return null;
      for(let p=this;p;p=p.parent)if(p.classList.contains(selector.slice(1)))return p;
      return null}
    querySelector(selector){return this.children.find(c=>c.classList.contains(selector.replace(':scope > .','')))||null}
    querySelectorAll(selector){return this.children.filter(c=>c.tag===selector)}
    setAttribute(k,v){this.attrs[k]=v}
  }
  const page=new Element('main','sn-single-page'),layout=new Element('div','sn-lesson-layout'),content=new Element('div','sn-post-content'),lesson=new Element('section','sn-study-actions');
  page.append(layout,lesson);layout.append(content);
  for(let i=0;i<number;i++){const h=new Element('h2');h.textContent='Heading '+i;content.append(h)}
  let side=new Element('aside','sn-sidebar'),video=new Element('section','sn-video-lesson'),materials=new Element('section','materials');
  if(hadSidebar){layout.append(side);if(hasVideo)side.append(video);side.append(materials)}
  let breakpoint={matches:true,addEventListener(_,f){this.change=f}};
  const document={activeElement:null,querySelector:()=>content,createElement:t=>new Element(t),getElementById:id=>content.children.find(h=>h.id===id)||null};
  vm.runInNewContext(source,{document,lesson,window:{matchMedia:()=>breakpoint}});
  side=layout.querySelector(':scope > .sn-sidebar');
  const tools=side.children[0];
  assert.equal(tools.className,'sn-lesson-tools');
  assert.equal(tools.children[0],lesson);
  const toc=side.children.find(c=>c.className==='sn-lesson-toc');
  if(number<2){assert.equal(toc,undefined);return}
  const details=toc.children[0],summary=details.children[0];
  assert.equal(details.open,false);
  assert.equal(summary.children[0].textContent,'In this lesson');
  assert.equal(summary.children[1].textContent,number+' sections');
  assert.equal(details.children[1].children.length,number);
  assert.equal(side.children.indexOf(toc),hasVideo?2:1);
  if(hasVideo)assert.equal(side.children[1],video);
  if(hadSidebar)assert(side.children.indexOf(materials)>side.children.indexOf(toc));
  details.open=true;
  breakpoint.matches=false;breakpoint.change();
  assert.equal(layout.children[0],tools);
  assert.equal(layout.children[1],toc);
  assert.equal(layout.children[2],content);
  assert.equal(details.open,true);
  assert.equal(side.hidden,!hadSidebar);
  breakpoint.matches=true;breakpoint.change();
  assert.equal(side.children[0],tools);
  assert.equal(side.children[hasVideo?2:1],toc);
  assert.equal(details.open,true);
  assert.equal(side.hidden,false);
  assert.equal(layout.children.filter(n=>n===toc).length,0);
}
scenario(true,12);
scenario(false,3);
scenario(false,3,false);
scenario(true,1);
"""
        result = subprocess.run(["node", "-e", script], cwd=ROOT, capture_output=True, text=True)
        self.assertEqual(result.returncode, 0, result.stderr)

    def test_disclosure_has_visible_affordance_and_focus(self):
        css = (ROOT / "assets/css/engagement.css").read_text(encoding="utf-8")
        self.assertIn(".sn-lesson-toc summary::after", css)
        self.assertIn(".sn-lesson-toc details[open] > summary::after", css)
        self.assertIn(".sn-lesson-toc summary:focus-visible", css)
        self.assertIn("min-height:48px", css)


if __name__ == "__main__":
    unittest.main()
