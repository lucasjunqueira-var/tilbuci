/*
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */

 package com.tilbuci.ui.window.movie;

/** OPENFL **/
import com.tilbuci.statictools.StringStatic;
import com.tilbuci.ui.base.InterfaceFactory;
import com.tilbuci.ui.component.IDButton;
import com.tilbuci.ui.base.HInterfaceContainer;
import openfl.events.Event;
import openfl.display.Stage;
//import openfl.Assets;
import com.tilbuci.statictools.Assets;

/** FEATHERS UI **/
import feathers.controls.Label;
import feathers.events.TriggerEvent;
import feathers.core.PopUpManager;

/** TILBUCI **/
import com.tilbuci.data.DataLoader;
import com.tilbuci.ui.window.PopupWindow;
import com.tilbuci.data.Global;
import com.tilbuci.data.GlobalPlayer;

class WindowMovieElearn extends PopupWindow {

    /**
        current activities
    **/
    private var _act:Array<TBActivity> = [ ];

    /**
        Constructor.
        @param  ac  the menu action mehtod
    **/
    public function new(ac:Dynamic) {
        // creating window
        super(ac, Global.ln.get('window-movieelearn-title'), 800, InterfaceFactory.pickValue(630, 690), false, true, true);
    }

    /**
        Drawing the interface.
    **/
    override public function startInterface(evt:Event = null):Void {
        // creating columns
        var order:HInterfaceContainer = this.ui.createHContainer('order');
        order.addChild(new IDButton('orderup', onUp, null, Assets.getBitmapData('btUp'), false));
        order.addChild(new IDButton('orderdown', onDown, null, Assets.getBitmapData('btDown'), false));
        order.setWidth(360);
        this.addForm(Global.ln.get('window-movieseq-title'), this.ui.createColumnHolder('columns', 
            this.ui.forge('leftcol', [
                { tp: 'Label', id: 'activities', tx: Global.ln.get('window-movieelearn-activities'), vr: '' }, 
                { tp: 'List', id: 'activities', vl: [ ], sl: null, ht: 300 }, 
                { tp: 'Custom', cont: order }, 
                { tp: 'Spacer', id: 'order', ht: 10, ln: false }, 
                { tp: 'Button', id: 'load', tx: Global.ln.get('window-movieelearn-load'), ac: this.onLoad },
                { tp: 'Button', id: 'remove', tx: Global.ln.get('window-movieelearn-remove'), ac: this.onRemove },
                { tp: 'Spacer', id: 'order', ht: 5, ln: false }, 
                { tp: 'Label', id: 'about', tx: Global.ln.get('window-movieelearn-about'), vr: Label.VARIANT_DETAIL }, 
            ]), 
            this.ui.forge('rightcol', [
                { tp: 'Label', id: 'properties', tx: Global.ln.get('window-movieelearn-properties'), vr: '' }, 
                { tp: 'Label', id: 'name', tx: Global.ln.get('window-movieelearn-name'), vr: Label.VARIANT_DETAIL }, 
                { tp: 'TInput', id: 'name', vl: '', vr: '' }, 
                { tp: 'Label', id: 'description', tx: Global.ln.get('window-movieelearn-description'), vr: Label.VARIANT_DETAIL }, 
                { tp: 'TInput', id: 'description', vl: '', vr: '' }, 
                { tp: 'Label', id: 'scene', tx: Global.ln.get('window-movieelearn-scene'), vr: Label.VARIANT_DETAIL }, 
                { tp: 'Select', id: 'scene', vl: [ ], sl: '' }, 
                { tp: 'Label', id: 'type', tx: Global.ln.get('window-movieelearn-type'), vr: Label.VARIANT_DETAIL }, 
                { tp: 'Select', id: 'type', vl: [
                    { text: Global.ln.get('window-movieelearn-tracked'), value: 'tracked' }, 
                    { text: Global.ln.get('window-movieelearn-free'), value: 'free' }, 
                ], sl: 'tracked' }, 
                { tp: 'Label', id: 'score', tx: Global.ln.get('window-movieelearn-score'), vr: Label.VARIANT_DETAIL }, 
                { tp: 'Numeric', id: 'score', mn: 0, mx: 100, vl: 60, st: 1 }, 
                { tp: 'Spacer', id: 'add', ht: 10, ln: false }, 
                { tp: 'Button', id: 'add', tx: Global.ln.get('window-movieelearn-add'), ac: this.onAdd },
                { tp: 'Button', id: 'update', tx: Global.ln.get('window-movieelearn-update'), ac: this.onUpdate },
            ]),
            this.ui.forge('bottom', [
                { tp: 'Button', id: 'create', tx: Global.ln.get('window-movieelearn-save'), ac: this.onSave }, 
            ]), 530));
            this.ui.listDbClick('activities', this.onLoad);
            this.ui.labels['about'].wordWrap = true;
            super.startInterface();
    }

    /**
        Releases resources used by the object.
    **/
    override public function kill():Void {
        super.kill();
    }

    /**
        Window action to run on display.
    **/
    override public function acStart():Void {
        this.ui.setListValues('activities', [ ]);
        this.ui.setSelectOptions('scene', [ ]);
        this.ui.setSelectValue('type', 'tracked');
        Global.ws.send('Scene/List', [ 'movie' => GlobalPlayer.movie.mvId ], this.onList);
    }

    /**
        Moves an activity up on sequence.
    **/
    private function onUp(evt:TriggerEvent):Void {
        if (this.ui.lists['activities'].selectedItem != null) {
            var index:Int = this.ui.lists['activities'].selectedIndex;
            if (index > 0) {
                var val:String = this.ui.lists['activities'].dataProvider.get(index).value;
                var newact:Array<TBActivity> = [ ];
                for (n in 0...this.ui.lists['activities'].dataProvider.length) {
                    if (n == (index - 1)) {
                        newact.push(this.ui.lists['activities'].dataProvider.get(index).value);
                        newact.push(this.ui.lists['activities'].dataProvider.get(n).value);
                    } else if (n != index) {
                        newact.push(this.ui.lists['activities'].dataProvider.get(n).value);
                    }
                }
                while (this._act.length > 0) this._act.shift();
                this._act = newact;
                this.refreshList();
                this.ui.setListSelectValue('activities', val);
            }
        }
    }

    /**
        Moves an activity down on sequence.
    **/
    private function onDown(evt:TriggerEvent):Void {
        if (this.ui.lists['activities'].selectedItem != null) {
            var index:Int = this.ui.lists['activities'].selectedIndex;
            if (index < (this.ui.lists['activities'].dataProvider.length - 1)) {
                var val:String = this.ui.lists['activities'].dataProvider.get(index).value;
                var newact:Array<TBActivity> = [ ];
                for (n in 0...this.ui.lists['activities'].dataProvider.length) {
                    if (n == index + 1) {
                        newact.push(this.ui.lists['activities'].dataProvider.get(n).value);
                        newact.push(this.ui.lists['activities'].dataProvider.get(index).value);
                    } else if (n != index) {
                        newact.push(this.ui.lists['activities'].dataProvider.get(n).value);
                    }
                }
                while (this._act.length > 0) this._act.shift();
                this._act = newact;
                this.refreshList();
                this.ui.setListSelectValue('activities', val);
            }
        }
    }

    /**
        Removes an activity.
    **/
    private function onRemove(evt:TriggerEvent):Void {
        if (this.ui.lists['activities'].selectedItem != null) {
            this._act.splice(this.ui.lists['activities'].selectedIndex, 1);
            this.refreshList();
        }
    }

    /**
        Adds an activity.
    **/
    private function onAdd(evt:TriggerEvent):Void {
        if (this.ui.inputs['name'].text == '') {
            this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-noname'), 420, 150, this.stage);
        } else if (this.ui.inputs['description'].text == '') {
            this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-nodescription'), 420, 150, this.stage);
        } else {
            var found:Bool = false;
            for (acts in this._act) {
                if (acts.sceneid == this.ui.selects['scene'].selectedItem.value) found = true;
            }
            if (found) {
                this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-noscene'), 420, 150, this.stage);
            } else {
                var score:Int = Math.round(this.ui.numerics['score'].value);
                if (score < 0) score = 0;
                if (score > 100) score = 100;
                this._act.push({
                    name: this.ui.inputs['name'].text, 
                    description: this.ui.inputs['description'].text, 
                    scenename: this.ui.selects['scene'].selectedItem.text, 
                    sceneid: this.ui.selects['scene'].selectedItem.value, 
                    type: this.ui.selects['type'].selectedItem.value, 
                    score: score
                });
                this.ui.inputs['name'].text = '';
                this.ui.inputs['description'].text = '';
                this.ui.setSelectValue('type', 'tracked');
                this.ui.numerics['score'].value = 60;
                this.refreshList();
            }
        }
    }

    /**
        Loads an activity data.
    **/
    private function onLoad(evt:TriggerEvent):Void {
        if (this.ui.lists['activities'].selectedItem != null) {
            var act:TBActivity = this.ui.lists['activities'].selectedItem.value;
            this.ui.inputs['name'].text = act.name;
            this.ui.inputs['description'].text = act.description;
            this.ui.setSelectValue('scene', act.sceneid);
            this.ui.setSelectValue('type', act.type);
            this.ui.numerics['score'].value = act.score;
        }
    }

    /**
        Updates an activity.
    **/
    private function onUpdate(evt:TriggerEvent):Void {
        if (this.ui.lists['activities'].selectedItem != null) {
            if (this.ui.inputs['name'].text == '') {
                this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-noname'), 420, 150, this.stage);
            } else if (this.ui.inputs['description'].text == '') {
                this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-nodescription'), 420, 150, this.stage);
            } else {
                var found:Bool = false;
                for (acts in this._act) {
                    if (acts.sceneid == this.ui.selects['scene'].selectedItem.value) found = true;
                }
                if (this.ui.selects['scene'].selectedItem.value == this.ui.lists['activities'].selectedItem.value.sceneid) found = false;
                if (found) {
                    this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-noscene'), 420, 150, this.stage);
                } else {
                    var score:Int = Math.round(this.ui.numerics['score'].value);
                    if (score < 0) score = 0;
                    if (score > 100) score = 100;
                    this._act[this.ui.lists['activities'].selectedIndex] = {
                        name: this.ui.inputs['name'].text, 
                        description: this.ui.inputs['description'].text, 
                        scenename: this.ui.selects['scene'].selectedItem.text, 
                        sceneid: this.ui.selects['scene'].selectedItem.value, 
                        type: this.ui.selects['type'].selectedItem.value, 
                        score: score
                    };
                    this.ui.inputs['name'].text = '';
                    this.ui.inputs['description'].text = '';
                    this.ui.setSelectValue('type', 'tracked');
                    this.ui.numerics['score'].value = 60;
                    this.refreshList();
                }
            }
        }
    }

    /**
        Refreshes the activities list.
    **/
    private function refreshList():Void {
        var list:Array<Dynamic> = [ ];
        for (act in this._act) list.push({
            text: act.name, 
            value: act
        });
        this.ui.setListValues('activities', list);
    }

    /**
        Save current activities.
    **/
    private function onSave(evt:TriggerEvent):Void {
        Global.ws.send('Movie/SaveElearning', [
            'movie' => GlobalPlayer.movie.mvId, 
            'data' => StringStatic.jsonStringify(this._act), 
        ], this.onSaveReturn);
    }

    /**
        Save command return.
    **/
    private function onSaveReturn(ok:Bool, ld:DataLoader):Void {
        var list:Array<Dynamic> = [ ];
        if (ok) {
            if (ld.map['e'] == 1) {
                Global.showPopup(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-ersave1'), 320, 150, Global.ln.get('default-ok'));
            } else if (ld.map['e'] == 2) {
                Global.showPopup(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-ersave'), 320, 150, Global.ln.get('default-ok'));
            } else {
                Global.showMsg(Global.ln.get('window-movieelearn-oksave'));
                PopUpManager.removePopUp(this);
            }
        } else {
            Global.showPopup(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-ersave'), 320, 150, Global.ln.get('default-ok'));
        }
    }

    /**
        The scenes list is available.
    **/
    private function onList(ok:Bool, ld:DataLoader):Void {
        if (!ok) {
            this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-nolist'), 420, 150, this.stage);
            PopUpManager.removePopUp(this);
        } else {
            if (ld.map['e'] == 0) {
                var ar:Array<Dynamic> = cast ld.map['list'];
                if (ar.length > 0) {
                    var items:Array<Dynamic> = [ ];
                    for (i in ar) items.push({ text: Reflect.field(i, 'title'), value: Reflect.field(i, 'id') });
                    this.ui.setSelectOptions('scene', items);
                }
                Global.ws.send('Movie/GetElearning', [ 'movie' => GlobalPlayer.movie.mvId ], this.onElearn);
            } else {
                this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-nolist'), 420, 150, this.stage);
                PopUpManager.removePopUp(this);
            }
        }
    }

    /**
        The e-learning setting is available.
    **/
    private function onElearn(ok:Bool, ld:DataLoader):Void {
        if (!ok) {
            this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-noelearn'), 420, 150, this.stage);
            this._act = [ ];
        } else {
            if (ld.map['e'] == 0) {
                this._act = [ ];
                var ar:Array<Dynamic> = cast ld.map['list'];
                if (ar.length > 0) {
                    for (i in ar) this._act.push({
                        'name': Reflect.field(i, 'name'), 
                        'description': Reflect.field(i, 'description'), 
                        'scenename': Reflect.field(i, 'scenename'), 
                        'sceneid': Reflect.field(i, 'sceneid'), 
                        'type': Reflect.field(i, 'type'), 
                        'score': Reflect.field(i, 'score')
                    });
                }
            } else {
                this.ui.createWarning(Global.ln.get('window-movieelearn-title'), Global.ln.get('window-movieelearn-noelearn'), 420, 150, this.stage);
                this._act = [ ];
            }
        }
        this.refreshList();
    }

}

/**
 * Structure for activity record.
 */
typedef TBActivity = {
    var name:String;
    var description:String;
    var scenename:String;
    var sceneid:String;
    var type:String;
    var score:Int;
}